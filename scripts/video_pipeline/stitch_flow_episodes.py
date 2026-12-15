#!/usr/bin/env python3
"""
Google Flow (Veo 3) 10-Episode Master Stitcher for Omkoi xAIoT 2027 (LEQS · RBRU)
Stitches 10 downloaded Google Flow clips (assets/videos/flow_clips/station<N>_ep01..10.mp4)
with Thai voiceover, sleek non-intrusive Thai subtitles (>85% unobstructed 3D Pixar video),
and subtle ambient music into a polished 1080p master MP4, SRT, and poster JPG.

Usage:
    python3 scripts/video_pipeline/stitch_flow_episodes.py docs/google_flow/station1_10episodes_flow.json
"""

from __future__ import annotations

import argparse
import json
import math
import os
import shutil
import struct
import subprocess
import sys
import tempfile
import time
import unicodedata
import wave
from pathlib import Path
from typing import Any, Dict, List, Optional, Tuple

from PIL import Image, ImageDraw, ImageFont

# ---------------------------------------------------------------------------
# Constants & Paths
# ---------------------------------------------------------------------------
WIDTH = 1920
HEIGHT = 1080
FPS = 30
SAMPLE_RATE = 44100

PROJECT_ROOT = Path(__file__).resolve().parents[2]
FLOW_CLIPS_DIR = PROJECT_ROOT / "assets" / "videos" / "flow_clips"
OUT_VIDEOS_DIR = PROJECT_ROOT / "assets" / "videos"

STATION_THEMES: Dict[int, Tuple[Tuple[int, int, int], Tuple[int, int, int]]] = {
    1: ((16, 185, 129), (52, 211, 153)),   # Emerald
    2: ((59, 130, 246), (96, 165, 250)),   # Blue
    3: ((249, 115, 22), (251, 146, 60)),   # Orange
    4: ((139, 92, 246), (167, 139, 250)),  # Violet
}

THAI_ATTACH_CHARS = set(
    "\u0e30\u0e31\u0e32\u0e33\u0e34\u0e35\u0e36\u0e37\u0e38\u0e39\u0e3a"
    "\u0e45\u0e47\u0e48\u0e49\u0e4a\u0e4b\u0e4c\u0e4d\u0e4e"
)


# ---------------------------------------------------------------------------
# Font & Thai Text Wrapping Utilities
# ---------------------------------------------------------------------------
def resolve_thai_fonts() -> Dict[str, Tuple[str, int]]:
    sukhumvit = "/System/Library/Fonts/Supplemental/SukhumvitSet.ttc"
    if os.path.exists(sukhumvit):
        return {
            "regular": (sukhumvit, 2),
            "medium": (sukhumvit, 3),
            "semibold": (sukhumvit, 4),
            "bold": (sukhumvit, 5),
        }

    thonburi = "/System/Library/Fonts/Supplemental/Thonburi.ttc"
    if os.path.exists(thonburi):
        return {
            "regular": (thonburi, 0),
            "medium": (thonburi, 0),
            "semibold": (thonburi, 1),
            "bold": (thonburi, 1),
        }

    thonburi_ui = "/System/Library/Fonts/ThonburiUI.ttc"
    if os.path.exists(thonburi_ui):
        return {
            "regular": (thonburi_ui, 0),
            "medium": (thonburi_ui, 0),
            "semibold": (thonburi_ui, 0),
            "bold": (thonburi_ui, 0),
        }

    sarabun_reg = os.path.expanduser("~/Library/Fonts/THSarabunNew.ttf")
    sarabun_bold = os.path.expanduser("~/Library/Fonts/THSarabun Bold.ttf")
    if os.path.exists(sarabun_reg):
        b = sarabun_bold if os.path.exists(sarabun_bold) else sarabun_reg
        return {
            "regular": (sarabun_reg, 0),
            "medium": (sarabun_reg, 0),
            "semibold": (b, 0),
            "bold": (b, 0),
        }

    raise RuntimeError("No Thai TrueType/TTC font found on this system.")


FONT_SPEC = resolve_thai_fonts()
_FONT_CACHE: Dict[Tuple[str, int], ImageFont.FreeTypeFont] = {}


def get_font(weight: str, size: int) -> ImageFont.FreeTypeFont:
    key = (weight, size)
    if key not in _FONT_CACHE:
        path, idx = FONT_SPEC.get(weight, FONT_SPEC["regular"])
        _FONT_CACHE[key] = ImageFont.truetype(path, size=size, index=idx)
    return _FONT_CACHE[key]


def split_thai_clusters(text: str) -> List[str]:
    clusters: List[str] = []
    for ch in text:
        if clusters and (ch in THAI_ATTACH_CHARS or unicodedata.category(ch) in ("Mn", "Mc", "Me")):
            clusters[-1] += ch
        else:
            clusters.append(ch)
    return clusters


def text_width(draw: ImageDraw.ImageDraw, text: str, font: ImageFont.FreeTypeFont) -> float:
    if not text:
        return 0.0
    bbox = draw.textbbox((0, 0), text, font=font)
    return float(bbox[2] - bbox[0])


def wrap_thai_text(
    draw: ImageDraw.ImageDraw,
    text: str,
    font: ImageFont.FreeTypeFont,
    max_width: int,
    max_lines: int = 2,
) -> List[str]:
    text = " ".join(text.strip().split())
    if not text:
        return []

    tokens = text.split(" ")
    lines: List[str] = []
    current = ""

    for token in tokens:
        candidate = f"{current} {token}".strip() if current else token
        if text_width(draw, candidate, font) <= max_width:
            current = candidate
            continue

        if current:
            lines.append(current)
            current = ""

        if text_width(draw, token, font) <= max_width:
            current = token
            continue

        clusters = split_thai_clusters(token)
        buf = ""
        for cl in clusters:
            if text_width(draw, buf + cl, font) <= max_width:
                buf += cl
            else:
                if buf:
                    lines.append(buf)
                buf = cl
        current = buf

    if current:
        lines.append(current)

    if len(lines) > max_lines:
        lines = lines[:max_lines]
        last = lines[-1]
        while last and text_width(draw, last + "…", font) > max_width:
            cl = split_thai_clusters(last)
            if len(cl) <= 1:
                break
            last = "".join(cl[:-1]).rstrip()
        lines[-1] = last + "…"

    return lines


def infer_gender(speaker_name: str) -> str:
    """Infer Thai TTS gender cleanly from speaker name."""
    name = speaker_name.strip()
    if any(k in name for k in ("ณมนรัก", "จิรภัทร", "นันทพร")):
        return "female"
    if any(k in name for k in ("อรรถกร", "ชีวะ", "นิพัทธ์")):
        return "male"
    return "female"


# ---------------------------------------------------------------------------
# Subprocess & FFprobe Helpers
# ---------------------------------------------------------------------------
def run_cmd(cmd: List[str], check: bool = True) -> subprocess.CompletedProcess:
    return subprocess.run(
        cmd,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        text=True,
        check=check,
    )


def ffprobe_duration(media_path: Path) -> float:
    if not media_path.exists() or media_path.stat().st_size < 128:
        return 0.0
    res = run_cmd(
        [
            "ffprobe",
            "-v", "error",
            "-show_entries", "format=duration",
            "-of", "default=noprint_wrappers=1:nokey=1",
            str(media_path),
        ],
        check=False,
    )
    if res.returncode != 0:
        return 0.0
    try:
        val = float(res.stdout.strip())
        return val if math.isfinite(val) and val > 0 else 0.0
    except ValueError:
        return 0.0


def ffprobe_has_audio(media_path: Path) -> bool:
    if not media_path.exists():
        return False
    res = run_cmd(
        [
            "ffprobe",
            "-v", "error",
            "-select_streams", "a",
            "-show_entries", "stream=codec_type",
            "-of", "csv=p=0",
            str(media_path),
        ],
        check=False,
    )
    return res.returncode == 0 and "audio" in res.stdout.lower()


# ---------------------------------------------------------------------------
# TTS Voiceover & Ambient Music Synthesizer
# ---------------------------------------------------------------------------
def synthesize_soft_chime_bed(wav_path: Path, duration: float) -> None:
    n_samples = int(max(duration, 1.0) * SAMPLE_RATE)
    bell_len = min(int(0.55 * SAMPLE_RATE), n_samples)
    frames = bytearray(n_samples * 2)
    freqs = (523.25, 659.25, 783.99)
    for i in range(bell_len):
        t = i / SAMPLE_RATE
        env = math.exp(-t * 7.0) * min(1.0, t / 0.015)
        val = sum(math.sin(2.0 * math.pi * f * t) for f in freqs) / len(freqs)
        sample = int(max(-1.0, min(1.0, val * env * 0.12)) * 32767)
        struct.pack_into("<h", frames, i * 2, sample)

    with wave.open(str(wav_path), "wb") as wf:
        wf.setnchannels(1)
        wf.setsampwidth(2)
        wf.setframerate(SAMPLE_RATE)
        wf.writeframes(bytes(frames))


def find_edge_tts_cmd() -> Optional[List[str]]:
    """Return command prefix for edge-tts (CLI binary or python -m edge_tts) if installed."""
    edge_bin = shutil.which("edge-tts")
    if edge_bin:
        return [edge_bin]
    probe = run_cmd([sys.executable, "-c", "import edge_tts"], check=False)
    if probe.returncode == 0:
        return [sys.executable, "-m", "edge_tts"]
    return None


def get_speaker_voice_profile(speaker_name: str) -> Tuple[str, str, str]:
    """
    Return a FIXED (voice, rate, pitch) Edge Neural TTS profile locked to each
    speaker's name so every speaker sounds 100% consistent across all 4 stations.
    """
    name = speaker_name.strip()
    if "อรรถกร" in name:
        return ("th-TH-NiwatNeural", "+0%", "-2Hz")
    if "ชีวะ" in name:
        return ("th-TH-NiwatNeural", "+2%", "+3Hz")
    if "ณมนรัก" in name:
        return ("th-TH-PremwadeeNeural", "+0%", "-2Hz")
    if "จิรภัทร" in name:
        return ("th-TH-PremwadeeNeural", "+2%", "+3Hz")
    # Default fallback by inferred gender
    if infer_gender(name) == "male":
        return ("th-TH-NiwatNeural", "+0%", "+0Hz")
    return ("th-TH-PremwadeeNeural", "+0%", "+0Hz")


def synthesize_tts_episode(
    narration: str,
    speaker_name: str,
    speaker_slot: int,
    fallback_dur: float,
    work_dir: Path,
    ep_num: int,
    edge_cmd: Optional[List[str]],
) -> Tuple[Path, float, bool]:
    """
    Generate Thai narration WAV for one episode with 100% consistent per-speaker voice:
      - Male speakers (อรรถกร, ชีวะ): Edge Neural TTS `th-TH-NiwatNeural` (fixed per-speaker profile)
      - Female speakers (ณมนรัก, จิรภัทร): Google Thai TTS `gTTS` (100% consistent, zero flaky drops)
        with subtle locked per-speaker timbre (`0.985` for ณมนรัก, `1.025` for จิรภัทร)
    """
    out_wav = work_dir / f"ep{ep_num:02d}_voice_raw.wav"
    text = narration.strip()
    gender = infer_gender(speaker_name)
    if not text:
        synthesize_soft_chime_bed(out_wav, fallback_dur)
        return out_wav, fallback_dur, False

    # 1. Female speakers -> gTTS (100% consistent natural Thai female voice across all 4 stations)
    if gender == "female":
        try:
            from gtts import gTTS  # type: ignore

            mp3_tmp = work_dir / f"ep{ep_num:02d}_gtts.mp3"
            if mp3_tmp.exists():
                mp3_tmp.unlink()
            gTTS(text=text, lang="th", slow=False).save(str(mp3_tmp))
            if ffprobe_duration(mp3_tmp) > 0.5:
                # Subtle locked timbre per female professor (keeps natural cadence, zero voice-switching)
                if "ณมนรัก" in speaker_name:
                    pitch_f = 0.985
                    label = "gTTS:Namonrak(0.985)"
                elif "จิรภัทร" in speaker_name:
                    pitch_f = 1.025
                    label = "gTTS:Jirapat(1.025)"
                else:
                    pitch_f = 1.000
                    label = "gTTS:Female(1.000)"
                af = (
                    f"asetrate=24000*{pitch_f:.3f},aresample={SAMPLE_RATE},"
                    f"atempo={1.0 / pitch_f:.4f},"
                    "loudnorm=I=-16:TP=-1.5:LRA=9"
                )
                run_cmd([
                    "ffmpeg", "-y", "-i", str(mp3_tmp),
                    "-ar", str(SAMPLE_RATE), "-ac", "1",
                    "-af", af,
                    str(out_wav),
                ])
                dur = ffprobe_duration(out_wav)
                if dur > 0.5:
                    print(f"    [TTS OK] Ep {ep_num:02d} -> {label}", flush=True)
                    return out_wav, dur, True
        except Exception as exc:
            print(f"    [TTS WARN] Ep {ep_num:02d} -> gTTS error ({exc}); trying fallback", flush=True)

    # 2. Male speakers (or female fallback) -> Edge Neural TTS with retries
    if edge_cmd:
        voice, rate_str, pitch_str = get_speaker_voice_profile(speaker_name)
        mp3_tmp = work_dir / f"ep{ep_num:02d}_edge.mp3"
        for attempt in range(1, 5):
            if mp3_tmp.exists():
                mp3_tmp.unlink()
            res = run_cmd(
                edge_cmd
                + [
                    "--voice", voice,
                    f"--rate={rate_str}",
                    f"--pitch={pitch_str}",
                    "--text", text,
                    "--write-media", str(mp3_tmp),
                ],
                check=False,
            )
            if res.returncode == 0 and ffprobe_duration(mp3_tmp) > 0.5:
                run_cmd([
                    "ffmpeg", "-y", "-i", str(mp3_tmp),
                    "-ar", str(SAMPLE_RATE), "-ac", "1",
                    "-af", "loudnorm=I=-16:TP=-1.5:LRA=9",
                    str(out_wav),
                ])
                dur = ffprobe_duration(out_wav)
                if dur > 0.5:
                    print(f"    [TTS OK] Ep {ep_num:02d} -> {voice} ({rate_str}, {pitch_str}, attempt {attempt})", flush=True)
                    return out_wav, dur, True
            time.sleep(min(1.0 * attempt, 3.0))
        print(f"    [TTS WARN] Ep {ep_num:02d} -> {voice} failed after 4 retries; falling back to say", flush=True)

    # 2. Try macOS say -v Kanya
    say_bin = shutil.which("say")
    if say_bin:
        aiff_tmp = work_dir / f"ep{ep_num:02d}_say.aiff"
        if gender == "male":
            rate = "185" if speaker_slot % 2 == 0 else "193"
            pitch_factor = 0.90 if speaker_slot % 2 == 0 else 0.94
            af = (
                f"asetrate=22050*{pitch_factor:.3f},aresample={SAMPLE_RATE},"
                f"atempo={1.0 / pitch_factor:.3f},equalizer=f=180:width_type=o:width=1.5:g=3,"
                "loudnorm=I=-16:TP=-1.5:LRA=11"
            )
        else:
            rate = "194" if speaker_slot % 2 == 0 else "202"
            pitch_factor = 1.00 if speaker_slot % 2 == 0 else 1.04
            af = (
                f"asetrate=22050*{pitch_factor:.3f},aresample={SAMPLE_RATE},"
                f"atempo={1.0 / pitch_factor:.3f},loudnorm=I=-16:TP=-1.5:LRA=11"
            )

        res = run_cmd([say_bin, "-v", "Kanya", "-r", rate, "-o", str(aiff_tmp), text], check=False)
        if res.returncode == 0 and aiff_tmp.exists() and aiff_tmp.stat().st_size > 8192:
            conv = run_cmd(
                ["ffmpeg", "-y", "-i", str(aiff_tmp), "-ar", str(SAMPLE_RATE), "-ac", "1", "-af", af, str(out_wav)],
                check=False,
            )
            dur = ffprobe_duration(out_wav)
            if conv.returncode == 0 and dur > 0.2:
                return out_wav, dur, True

    # 3. Clean fallback bed
    synthesize_soft_chime_bed(out_wav, fallback_dur)
    return out_wav, fallback_dur, False


def generate_ambient_music(wav_path: Path, total_duration: float) -> None:
    """Pure-Python warm gentle ambient instrumental loop (Cmaj7 -> Am7 -> Fmaj7 -> G6)."""
    dur = max(total_duration + 1.0, 8.0)
    loop_sec = 16.0
    sr = 22050
    n_loop = int(loop_sec * sr)
    chords = [
        (130.81, 196.00, 246.94, 329.63, 392.00),
        (110.00, 164.81, 196.00, 261.63, 329.63),
        (87.31, 130.81, 164.81, 220.00, 261.63),
        (98.00, 146.83, 164.81, 246.94, 293.66),
    ]
    n_chord = int((loop_sec / len(chords)) * sr)
    loop_buf = bytearray(n_loop * 4)
    two_pi = 2.0 * math.pi

    for c_idx, freqs in enumerate(chords):
        base = c_idx * n_chord
        w0, w1, w2, w3, w4 = [two_pi * f / sr for f in freqs]
        w3_r = two_pi * (freqs[3] * 1.0025) / sr
        w4_r = two_pi * (freqs[4] * 0.9975) / sr
        for j in range(n_chord):
            t_local = j / sr
            env = math.sin(math.pi * j / n_chord) ** 0.55
            pulse = 0.88 + 0.12 * math.sin(two_pi * 0.5 * t_local)
            bass = 0.30 * math.sin(w0 * j) + 0.12 * math.sin(2.0 * w0 * j)
            mid = 0.22 * math.sin(w1 * j) + 0.18 * math.sin(w2 * j)
            top_l = 0.16 * math.sin(w3 * j) + 0.14 * math.sin(w4 * j)
            top_r = 0.16 * math.sin(w3_r * j) + 0.14 * math.sin(w4_r * j)
            sl = int(max(-1.0, min(1.0, (bass + mid + top_l) * env * pulse * 0.42)) * 32767)
            sr_val = int(max(-1.0, min(1.0, (bass + mid + top_r) * env * pulse * 0.42)) * 32767)
            struct.pack_into("<hh", loop_buf, (base + j) * 4, sl, sr_val)

    total_samples = int(dur * sr)
    full_buf = bytearray()
    for _ in range((total_samples // n_loop) + 1):
        full_buf.extend(loop_buf)
    full_buf = full_buf[: total_samples * 4]

    raw_music = wav_path.with_suffix(".raw.wav")
    with wave.open(str(raw_music), "wb") as wf:
        wf.setnchannels(2)
        wf.setsampwidth(2)
        wf.setframerate(sr)
        wf.writeframes(bytes(full_buf))

    fade_out_st = max(0.0, total_duration - 2.0)
    run_cmd([
        "ffmpeg", "-y", "-i", str(raw_music),
        "-ar", str(SAMPLE_RATE), "-ac", "2",
        "-af", f"atrim=0:{total_duration:.3f},afade=t=in:st=0:d=1.2,afade=t=out:st={fade_out_st:.3f}:d=2.0",
        str(wav_path),
    ])
    raw_music.unlink(missing_ok=True)


# ---------------------------------------------------------------------------
# Non-Intrusive RGBA Overlay Renderer (>85% Unobstructed Video)
# ---------------------------------------------------------------------------
def render_episode_overlay_png(
    out_png: Path,
    station_id: int,
    episode_num: int,
    total_episodes: int,
    title_th: str,
    speaker_name: str,
    narration_th: str,
    theme_rgb: Tuple[int, int, int],
    accent_rgb: Tuple[int, int, int],
) -> None:
    """
    Render a sleek, minimal 1920x1080 RGBA overlay keeping >85% of the 3D Pixar video unobstructed:
      - Top-left compact dark-glass pill: ฐานที่ <N> · ตอนที่ <ep>/10 + short Thai title
      - Bottom sleek semi-transparent subtitle bar with speaker badge + wrapped Thai subtitle
    """
    canvas = Image.new("RGBA", (WIDTH, HEIGHT), (0, 0, 0, 0))
    draw = ImageDraw.Draw(canvas)

    # ---------------- 1. Top-Left Sleek Dark-Glass Pill ----------------
    f_badge = get_font("bold", 22)
    f_title = get_font("semibold", 23)
    badge_txt = f"ฐานที่ {station_id} · ตอนที่ {episode_num}/{total_episodes}"
    badge_w = int(text_width(draw, badge_txt, f_badge)) + 30

    # Keep title concise so pill stays sleek on the top-left
    max_title_w = 880
    title_lines = wrap_thai_text(draw, title_th, f_title, max_title_w, max_lines=1)
    short_title = title_lines[0] if title_lines else title_th
    title_w = int(text_width(draw, short_title, f_title))

    pill_x0, pill_y0 = 40, 32
    pill_h = 54
    pill_x1 = min(WIDTH - 40, pill_x0 + badge_w + 22 + title_w + 28)
    pill_y1 = pill_y0 + pill_h

    draw.rounded_rectangle(
        (pill_x0, pill_y0, pill_x1, pill_y1),
        radius=16,
        fill=(11, 17, 32, 188),
        outline=(*accent_rgb, 145),
        width=2,
    )
    # Accent sub-pill for station/episode counter
    draw.rounded_rectangle(
        (pill_x0 + 6, pill_y0 + 6, pill_x0 + 6 + badge_w, pill_y1 - 6),
        radius=12,
        fill=(*theme_rgb, 240),
    )
    draw.text((pill_x0 + 21, pill_y0 + 13), badge_txt, font=f_badge, fill=(9, 15, 28, 255))
    draw.text((pill_x0 + badge_w + 22, pill_y0 + 12), short_title, font=f_title, fill=(248, 250, 252, 250))

    # ---------------- 2. Bottom Compact Semi-Transparent Subtitle Bar ----------------
    # Only ~118px tall at the very bottom (plus 24px speaker pill), keeping ~87% of frame clear!
    bar_x0, bar_x1 = 110, WIDTH - 110
    f_sub = get_font("semibold", 30)
    sub_lines = wrap_thai_text(draw, narration_th, f_sub, (bar_x1 - bar_x0) - 64, max_lines=2)

    bar_h = 88 if len(sub_lines) <= 1 else 118
    bar_y1 = HEIGHT - 26
    bar_y0 = bar_y1 - bar_h

    draw.rounded_rectangle(
        (bar_x0, bar_y0, bar_x1, bar_y1),
        radius=18,
        fill=(9, 14, 27, 198),
        outline=(*theme_rgb, 145),
        width=2,
    )

    # Compact speaker name badge perched on top-left of subtitle bar
    f_spk = get_font("bold", 20)
    spk_w = int(text_width(draw, speaker_name, f_spk)) + 32
    spk_x0 = bar_x0 + 24
    spk_y0 = bar_y0 - 20
    draw.rounded_rectangle(
        (spk_x0, spk_y0, spk_x0 + spk_w, spk_y0 + 36),
        radius=10,
        fill=(*theme_rgb, 245),
    )
    draw.text((spk_x0 + 16, spk_y0 + 5), speaker_name, font=f_spk, fill=(9, 15, 28, 255))

    # Centered-left crisp Thai subtitle lines
    y_text = bar_y0 + (26 if len(sub_lines) <= 1 else 22)
    for idx, line in enumerate(sub_lines):
        draw.text((bar_x0 + 32, y_text + idx * 44), line, font=f_sub, fill=(248, 250, 252, 255))

    canvas.save(out_png)


# ---------------------------------------------------------------------------
# SRT Writer
# ---------------------------------------------------------------------------
def fmt_srt_time(seconds: float) -> str:
    ms = int(round(max(0.0, seconds) * 1000))
    hrs = ms // 3_600_000
    ms %= 3_600_000
    mins = ms // 60_000
    ms %= 60_000
    secs = ms // 1000
    ms %= 1000
    return f"{hrs:02d}:{mins:02d}:{secs:02d},{ms:03d}"


def write_srt(entries: List[Tuple[float, float, str, str]], srt_path: Path) -> None:
    lines: List[str] = []
    for idx, (st, en, spk, text) in enumerate(entries, start=1):
        lines.append(str(idx))
        lines.append(f"{fmt_srt_time(st)} --> {fmt_srt_time(en)}")
        lines.append(f"{spk}: {text.strip()}")
        lines.append("")
    srt_path.write_text("\n".join(lines), encoding="utf-8")


# ---------------------------------------------------------------------------
# Episode Builder & Master Stitcher
# ---------------------------------------------------------------------------
def build_stitched_episode(
    flow_clip: Path,
    overlay_png: Path,
    voice_raw_wav: Path,
    voice_raw_dur: float,
    has_real_speech: bool,
    clip_dur: float,
    clip_has_audio: bool,
    out_video_mp4: Path,
    out_audio_wav: Path,
) -> float:
    """
    Scale/pad Flow clip to 1920x1080@30fps, overlay minimal RGBA Thai UI, fit narration
    smoothly (gentle atempo up to 1.15x, or clone last frame slightly if still longer),
    and mix voiceover + optional ducked Flow clip audio (-26 dB).
    Returns the final episode duration in seconds.
    """
    # Compute target episode duration & narration tempo
    extra_video_pad = 0.0
    if has_real_speech and voice_raw_dur > 0.2:
        usable_clip = max(1.0, clip_dur - 0.25)
        if voice_raw_dur <= usable_clip:
            tempo = 1.0
            final_dur = clip_dur
        else:
            needed_tempo = voice_raw_dur / usable_clip
            if needed_tempo <= 1.15:
                tempo = needed_tempo
                final_dur = clip_dur
            else:
                tempo = 1.15
                final_dur = (voice_raw_dur / tempo) + 0.35
                extra_video_pad = max(0.0, final_dur - clip_dur)
    else:
        tempo = 1.0
        final_dur = clip_dur

    final_dur = round(final_dur, 3)

    # 1. Build video track (scale/pad to 1920x1080@30fps + optional last-frame clone + RGBA overlay)
    tpad_filter = f",tpad=stop_mode=clone:stop_duration={extra_video_pad + 0.2:.3f}" if extra_video_pad > 0.02 else ""
    fade_out_st = max(0.0, final_dur - 0.25)
    v_fc = (
        f"[0:v]scale={WIDTH}:{HEIGHT}:force_original_aspect_ratio=decrease,"
        f"pad={WIDTH}:{HEIGHT}:(ow-iw)/2:(oh-ih)/2:color=black,"
        f"fps={FPS}{tpad_filter},trim=0:{final_dur:.3f},setpts=PTS-STARTPTS,format=rgba[bg];"
        f"[bg][1:v]overlay=0:0:shortest=1,"
        f"fade=t=in:st=0:d=0.25,fade=t=out:st={fade_out_st:.3f}:d=0.25,"
        f"format=yuv420p[v]"
    )
    run_cmd([
        "ffmpeg", "-y",
        "-i", str(flow_clip),
        "-loop", "1", "-t", f"{final_dur:.3f}", "-i", str(overlay_png),
        "-filter_complex", v_fc,
        "-map", "[v]", "-an",
        "-t", f"{final_dur:.3f}",
        "-c:v", "libx264", "-preset", "ultrafast", "-crf", "16",
        "-pix_fmt", "yuv420p", "-r", str(FPS),
        str(out_video_mp4),
    ])

    # 2. Build episode audio track (Thai voiceover + optional ducked Flow audio at -26 dB)
    if has_real_speech and voice_raw_dur > 0.2:
        if tempo > 1.001:
            v_af = (
                f"atempo={tempo:.4f},loudnorm=I=-16:TP=-1.5:LRA=11,"
                f"apad=whole_dur={final_dur:.3f},atrim=0:{final_dur:.3f}"
            )
        else:
            lead_ms = int(min(300, max(100, (final_dur - voice_raw_dur) * 350)))
            v_af = (
                f"loudnorm=I=-16:TP=-1.5:LRA=11,adelay={lead_ms}|{lead_ms},"
                f"apad=whole_dur={final_dur:.3f},atrim=0:{final_dur:.3f}"
            )
    else:
        v_af = f"apad=whole_dur={final_dur:.3f},atrim=0:{final_dur:.3f}"

    if clip_has_audio:
        a_fc = (
            f"[0:a]aformat=sample_rates={SAMPLE_RATE}:channel_layouts=stereo,{v_af}[va];"
            f"[1:a]aformat=sample_rates={SAMPLE_RATE}:channel_layouts=stereo,"
            f"apad=whole_dur={final_dur:.3f},atrim=0:{final_dur:.3f},volume=-26dB[fa];"
            f"[va][fa]amix=inputs=2:duration=first:dropout_transition=1:normalize=0[aout]"
        )
        run_cmd([
            "ffmpeg", "-y",
            "-i", str(voice_raw_wav),
            "-i", str(flow_clip),
            "-filter_complex", a_fc,
            "-map", "[aout]",
            "-ar", str(SAMPLE_RATE), "-ac", "2",
            str(out_audio_wav),
        ])
    else:
        run_cmd([
            "ffmpeg", "-y",
            "-i", str(voice_raw_wav),
            "-af", f"aformat=sample_rates={SAMPLE_RATE}:channel_layouts=stereo,{v_af}",
            "-ar", str(SAMPLE_RATE), "-ac", "2",
            str(out_audio_wav),
        ])

    return final_dur


def stitch_station_episodes(json_path: Path, allow_missing: bool = False) -> None:
    t0 = time.time()
    episodes: List[Dict[str, Any]] = json.loads(json_path.read_text(encoding="utf-8"))
    if not isinstance(episodes, list) or not episodes:
        raise ValueError(f"Expected non-empty JSON array in {json_path}")

    station_id = int(episodes[0]["station_id"])
    theme_rgb, accent_rgb = STATION_THEMES.get(station_id, ((16, 185, 129), (52, 211, 153)))

    # Validate clip presence upfront
    present: List[Tuple[Dict[str, Any], Path]] = []
    missing: List[Path] = []
    for ep in episodes:
        clip_path = FLOW_CLIPS_DIR / ep["filename"]
        if clip_path.exists() and clip_path.stat().st_size > 10_000:
            present.append((ep, clip_path))
        else:
            missing.append(clip_path)

    if missing and not allow_missing:
        print(f"[Station {station_id}] Missing {len(missing)}/{len(episodes)} Google Flow clip(s):", file=sys.stderr)
        for m in missing:
            print(f"  - {m.relative_to(PROJECT_ROOT)}", file=sys.stderr)
        print("Download these clips from Google Flow into assets/videos/flow_clips/ and re-run.", file=sys.stderr)
        sys.exit(2)

    if not present:
        print(f"[Station {station_id}] No Flow clips found to stitch.", file=sys.stderr)
        sys.exit(2)

    OUT_VIDEOS_DIR.mkdir(parents=True, exist_ok=True)
    out_mp4 = OUT_VIDEOS_DIR / f"station{station_id}_flow_master.mp4"
    out_srt = OUT_VIDEOS_DIR / f"station{station_id}_flow_master.srt"
    out_poster = OUT_VIDEOS_DIR / f"station{station_id}_flow_poster.jpg"

    edge_cmd = find_edge_tts_cmd()
    speaker_slots: Dict[str, int] = {}

    print(f"[Station {station_id}] Stitching {len(present)}/{len(episodes)} Google Flow episodes from {json_path.name} ...")

    with tempfile.TemporaryDirectory(prefix=f"omkoi_flow_st{station_id}_") as tmp_str:
        tmp = Path(tmp_str)
        ep_videos: List[Path] = []
        ep_audios: List[Path] = []
        srt_entries: List[Tuple[float, float, str, str]] = []
        any_real_speech = False
        cursor = 0.0

        for idx, (ep, clip_path) in enumerate(present):
            ep_num = int(ep.get("episode", idx + 1))
            spk_name = str(ep.get("speaker_name", "วิทยากร"))
            if spk_name not in speaker_slots:
                speaker_slots[spk_name] = len(speaker_slots)

            target_dur = float(ep.get("duration_sec", 8.0))
            real_clip_dur = ffprobe_duration(clip_path)
            clip_dur = real_clip_dur if real_clip_dur > 0.5 else target_dur
            clip_has_audio = ffprobe_has_audio(clip_path)

            voice_wav, voice_dur, is_real = synthesize_tts_episode(
                str(ep.get("narration_th", "")),
                spk_name,
                speaker_slots[spk_name],
                clip_dur,
                tmp,
                ep_num,
                edge_cmd,
            )
            any_real_speech = any_real_speech or is_real

            ov_png = tmp / f"ep{ep_num:02d}_overlay.png"
            render_episode_overlay_png(
                ov_png,
                station_id,
                ep_num,
                len(episodes),
                str(ep.get("title_th", "")),
                spk_name,
                str(ep.get("narration_th", "")),
                theme_rgb,
                accent_rgb,
            )

            ep_v = tmp / f"ep{ep_num:02d}_v.mp4"
            ep_a = tmp / f"ep{ep_num:02d}_a.wav"
            final_ep_dur = build_stitched_episode(
                clip_path,
                ov_png,
                voice_wav,
                voice_dur,
                is_real,
                clip_dur,
                clip_has_audio,
                ep_v,
                ep_a,
            )
            print(
                f"  Ep {ep_num:02d}/{len(episodes)}: {clip_path.name} "
                f"(clip={clip_dur:.1f}s, voice={voice_dur:.1f}s -> {final_ep_dur:.1f}s)"
            )

            # Extract poster from Episode 1 at t=2s
            if idx == 0:
                poster_t = min(2.0, max(0.2, final_ep_dur * 0.25))
                run_cmd([
                    "ffmpeg", "-y", "-ss", f"{poster_t:.2f}", "-i", str(ep_v),
                    "-vframes", "1", "-q:v", "2", str(out_poster),
                ])

            ep_videos.append(ep_v)
            ep_audios.append(ep_a)
            srt_entries.append((cursor, cursor + final_ep_dur, spk_name, str(ep.get("narration_th", ""))))
            cursor += final_ep_dur

        total_dur = cursor
        if not any_real_speech:
            print(
                "  [Note] Local TTS unavailable in current environment; using ambient + chime bed.\n"
                "         Re-run in macOS Terminal (or with `pip install edge-tts`) for full Thai voiceover."
            )

        v_concat = tmp / "v_concat.txt"
        v_concat.write_text("\n".join(f"file '{p.resolve()}'" for p in ep_videos), encoding="utf-8")
        a_concat = tmp / "a_concat.txt"
        a_concat.write_text("\n".join(f"file '{p.resolve()}'" for p in ep_audios), encoding="utf-8")

        voice_all = tmp / "voice_all.wav"
        run_cmd(["ffmpeg", "-y", "-f", "concat", "-safe", "0", "-i", str(a_concat), "-c", "copy", str(voice_all)])

        music_wav = tmp / "ambient_music.wav"
        generate_ambient_music(music_wav, total_dur)

        # Mix voiceover + subtle ambient music (-24 dB under speech, -14 dB when ambient-only fallback)
        music_vol = "-24dB" if any_real_speech else "-14dB"
        mix_fc = (
            f"[1:a]volume=1.0[va];"
            f"[2:a]volume={music_vol}[ma];"
            f"[va][ma]amix=inputs=2:duration=first:dropout_transition=2:normalize=0,"
            f"alimiter=limit=0.95[aout]"
        )

        run_cmd([
            "ffmpeg", "-y",
            "-f", "concat", "-safe", "0", "-i", str(v_concat),
            "-i", str(voice_all),
            "-i", str(music_wav),
            "-filter_complex", mix_fc,
            "-map", "0:v", "-map", "[aout]",
            "-c:v", "libx264", "-pix_fmt", "yuv420p", "-preset", "fast", "-crf", "20",
            "-c:a", "aac", "-b:a", "128k", "-ar", str(SAMPLE_RATE),
            "-movflags", "+faststart",
            "-shortest",
            str(out_mp4),
        ])

        write_srt(srt_entries, out_srt)

    final_dur = ffprobe_duration(out_mp4)
    size_mb = out_mp4.stat().st_size / (1024 * 1024)
    elapsed = time.time() - t0
    print(
        f"[Station {station_id}] MASTER READY in {elapsed:.1f}s -> "
        f"{out_mp4.relative_to(PROJECT_ROOT)} ({final_dur:.1f}s, {size_mb:.2f} MB), "
        f"{out_poster.relative_to(PROJECT_ROOT)}, {out_srt.relative_to(PROJECT_ROOT)}"
    )


def main() -> None:
    parser = argparse.ArgumentParser(
        description="Stitch 10 Google Flow (Veo 3) clips with Thai voiceover, subtitles, and ambient music."
    )
    parser.add_argument("episodes_json", help="Path to docs/google_flow/station<N>_10episodes_flow.json")
    parser.add_argument(
        "--allow-missing",
        action="store_true",
        help="Stitch only the clips currently present in assets/videos/flow_clips/ instead of failing on missing clips.",
    )
    args = parser.parse_args()

    json_path = Path(args.episodes_json).resolve()
    if not json_path.exists():
        print(f"Error: JSON file not found: {json_path}", file=sys.stderr)
        sys.exit(1)

    stitch_station_episodes(json_path, allow_missing=args.allow_missing)


if __name__ == "__main__":
    main()
