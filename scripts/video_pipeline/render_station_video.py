#!/usr/bin/env python3
"""
Hybrid Local 1080p Educational Video Renderer for Omkoi xAIoT 2027 (LEQS · RBRU)
Produces ~60-second Thai preview MP4 videos (1920x1080 @ 30fps), poster JPGs,
and synchronized SRT subtitles from station JSON specs, with seamless drop-in
slots for Google Flow (Veo 3) 3D Pixar animated clips.

Usage:
    python3 scripts/video_pipeline/render_station_video.py scripts/video_pipeline/specs/station1.json
"""

from __future__ import annotations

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

from PIL import Image, ImageDraw, ImageFilter, ImageFont

# ---------------------------------------------------------------------------
# Constants & Paths
# ---------------------------------------------------------------------------
WIDTH = 1920
HEIGHT = 1080
FPS = 30
SAMPLE_RATE = 44100

PROJECT_ROOT = Path(__file__).resolve().parents[2]

# Thai combining characters and trailing vowels that must stay attached to base char
THAI_ATTACH_CHARS = set(
    "\u0e30\u0e31\u0e32\u0e33\u0e34\u0e35\u0e36\u0e37\u0e38\u0e39\u0e3a"
    "\u0e45\u0e47\u0e48\u0e49\u0e4a\u0e4b\u0e4c\u0e4d\u0e4e"
)


# ---------------------------------------------------------------------------
# Color & Font Utilities
# ---------------------------------------------------------------------------
def hex_to_rgb(hex_color: str, default: Tuple[int, int, int] = (16, 185, 129)) -> Tuple[int, int, int]:
    try:
        h = hex_color.strip().lstrip("#")
        if len(h) == 3:
            h = "".join(c * 2 for c in h)
        if len(h) == 6:
            return (int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16))
    except Exception:
        pass
    return default


def resolve_thai_fonts() -> Dict[str, Tuple[str, int]]:
    """Find best available macOS Thai TrueType/TTC fonts for regular/medium/semibold/bold."""
    sukhumvit = "/System/Library/Fonts/Supplemental/SukhumvitSet.ttc"
    if os.path.exists(sukhumvit):
        return {
            "regular": (sukhumvit, 2),   # Text
            "medium": (sukhumvit, 3),    # Medium
            "semibold": (sukhumvit, 4),  # Semi Bold
            "bold": (sukhumvit, 5),      # Bold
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
    """Split text into grapheme clusters so Thai vowels/tone marks never separate."""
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
    max_lines: int = 3,
) -> List[str]:
    """Wrap Thai/English mixed text cleanly by spaces first, then Thai grapheme clusters."""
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

        # If single token still fits on a fresh line
        if text_width(draw, token, font) <= max_width:
            current = token
            continue

        # Break long Thai token by grapheme clusters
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


# ---------------------------------------------------------------------------
# Subprocess & Media Probing Helpers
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


# ---------------------------------------------------------------------------
# Audio: TTS Voiceover + Ambient Music Synthesizer
# ---------------------------------------------------------------------------
def synthesize_soft_chime_bed(wav_path: Path, duration: float) -> None:
    """Fallback clean audio bed (gentle soft entry bell + silence) if TTS is unavailable."""
    n_samples = int(max(duration, 1.0) * SAMPLE_RATE)
    bell_len = min(int(0.65 * SAMPLE_RATE), n_samples)
    frames = bytearray(n_samples * 2)
    freqs = (523.25, 659.25, 783.99)  # C5, E5, G5 warm triad
    for i in range(bell_len):
        t = i / SAMPLE_RATE
        env = math.exp(-t * 6.5) * min(1.0, t / 0.015)
        val = sum(math.sin(2.0 * math.pi * f * t) for f in freqs) / len(freqs)
        sample = int(max(-1.0, min(1.0, val * env * 0.14)) * 32767)
        struct.pack_into("<h", frames, i * 2, sample)

    with wave.open(str(wav_path), "wb") as wf:
        wf.setnchannels(1)
        wf.setsampwidth(2)
        wf.setframerate(SAMPLE_RATE)
        wf.writeframes(bytes(frames))


def synthesize_tts_scene(
    narration: str,
    gender: str,
    speaker_index: int,
    target_sec: float,
    work_dir: Path,
    scene_idx: int,
) -> Tuple[Path, float, bool]:
    """
    Generate Thai narration WAV for one scene.
    Returns (wav_path, actual_duration_sec, has_real_speech).
    Priority:
      1) edge-tts (th-TH-NiwatNeural / th-TH-PremwadeeNeural)
      2) macOS say -v Kanya (rate & subtle pitch/EQ differentiated per speaker)
      3) Soft chime silence bed (fallback in restricted headless/sandbox environments)
    """
    out_wav = work_dir / f"voice_{scene_idx:02d}.wav"
    text = narration.strip()
    if not text:
        synthesize_soft_chime_bed(out_wav, target_sec)
        return out_wav, target_sec, False

    # 1. Try edge-tts if installed (CLI on PATH or python -m edge_tts)
    edge_bin = shutil.which("edge-tts")
    edge_cmd_prefix: Optional[List[str]] = [edge_bin] if edge_bin else None
    if not edge_cmd_prefix:
        try:
            import edge_tts  # noqa: F401
            edge_cmd_prefix = [sys.executable, "-m", "edge_tts"]
        except ImportError:
            edge_cmd_prefix = None
    if edge_cmd_prefix:
        voice = "th-TH-NiwatNeural" if gender == "male" else "th-TH-PremwadeeNeural"
        rate_str = "+0%" if speaker_index % 2 == 0 else "+4%"
        mp3_tmp = work_dir / f"voice_{scene_idx:02d}_edge.mp3"
        res = run_cmd(
            [*edge_cmd_prefix, "--voice", voice, f"--rate={rate_str}", "--text", text, "--write-media", str(mp3_tmp)],
            check=False,
        )
        if res.returncode == 0 and ffprobe_duration(mp3_tmp) > 0.2:
            run_cmd([
                "ffmpeg", "-y", "-i", str(mp3_tmp),
                "-ar", str(SAMPLE_RATE), "-ac", "1",
                "-af", "loudnorm=I=-16:TP=-1.5:LRA=11",
                str(out_wav),
            ])
            dur = ffprobe_duration(out_wav)
            if dur > 0.2:
                return out_wav, dur, True

    # 2. Try macOS say -v Kanya
    say_bin = shutil.which("say")
    if say_bin:
        aiff_tmp = work_dir / f"voice_{scene_idx:02d}_say.aiff"
        if gender == "male":
            rate = "182" if speaker_index % 2 == 0 else "190"
            # Subtle warm lower-pitch formant/EQ shift so male speakers sound distinct from female Kanya
            pitch_factor = 0.90 if speaker_index % 2 == 0 else 0.94
            af = (
                f"asetrate=22050*{pitch_factor:.3f},aresample={SAMPLE_RATE},"
                f"atempo={1.0 / pitch_factor:.3f},equalizer=f=180:width_type=o:width=1.5:g=3,"
                "loudnorm=I=-16:TP=-1.5:LRA=11"
            )
        else:
            rate = "192" if speaker_index % 2 == 0 else "200"
            pitch_factor = 1.00 if speaker_index % 2 == 0 else 1.04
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
    synthesize_soft_chime_bed(out_wav, target_sec)
    return out_wav, target_sec, False


def pad_or_fit_audio(
    src_wav: Path,
    raw_dur: float,
    final_dur: float,
    out_wav: Path,
) -> None:
    """Pad with gentle leading/trailing breath or slightly speed-fit audio to match final_dur."""
    if raw_dur <= 0.1:
        synthesize_soft_chime_bed(out_wav, final_dur)
        return

    if raw_dur > final_dur - 0.2:
        # Gently speed up (capped at 1.15x) so narration fits cleanly without abrupt cut
        tempo = min(1.15, max(1.0, raw_dur / max(0.5, final_dur - 0.25)))
        af = f"atempo={tempo:.4f},apad=whole_dur={final_dur:.3f},atrim=0:{final_dur:.3f}"
    else:
        lead_ms = int(min(350, max(120, (final_dur - raw_dur) * 350)))
        af = f"adelay={lead_ms}|{lead_ms},apad=whole_dur={final_dur:.3f},atrim=0:{final_dur:.3f}"

    run_cmd([
        "ffmpeg", "-y", "-i", str(src_wav),
        "-ar", str(SAMPLE_RATE), "-ac", "1",
        "-af", af,
        str(out_wav),
    ])


def generate_ambient_music(wav_path: Path, total_duration: float) -> None:
    """
    Synthesize a warm, gentle ambient instrumental loop in pure Python (wave + math):
    Soft mellow electric-piano/pad progression (Cmaj7 -> Am7 -> Fmaj7 -> G6) with
    smooth envelopes, gentle shimmer harmonics, and subtle stereo width.
    """
    dur = max(total_duration + 1.0, 8.0)
    # 16-second seamless 4-chord cycle (4 seconds per chord)
    loop_sec = 16.0
    loop_samples = int(loop_sec * SAMPLE_RATE)

    chords = [
        # Cmaj7: C3, G3, B3, E4, G4
        (130.81, 196.00, 246.94, 329.63, 392.00),
        # Am7: A2, E3, G3, C4, E4
        (110.00, 164.81, 196.00, 261.63, 329.63),
        # Fmaj7: F2, C3, E3, A3, C4
        (87.31, 130.81, 164.81, 220.00, 261.63),
        # G6: G2, D3, E3, B3, D4
        (98.00, 146.83, 164.81, 246.94, 293.66),
    ]
    chord_sec = loop_sec / len(chords)

    # Precompute one 16-second stereo loop (fast enough in pure Python: ~705k samples,
    # wait: 705k samples * 5 sines in Python takes ~1.5s -> let's use 22050 Hz for music
    # synthesis then resample cleanly in ffmpeg, taking only ~0.4s!)
    sr = 22050
    n_loop = int(loop_sec * sr)
    n_chord = int(chord_sec * sr)
    loop_buf = bytearray(n_loop * 4)  # stereo 16-bit

    two_pi = 2.0 * math.pi
    for c_idx, freqs in enumerate(chords):
        base_offset = c_idx * n_chord
        # Precompute angular frequencies
        w0, w1, w2, w3, w4 = [two_pi * f / sr for f in freqs]
        # Slight detune for lush stereo warmth
        w3_r = two_pi * (freqs[3] * 1.0025) / sr
        w4_r = two_pi * (freqs[4] * 0.9975) / sr
        for j in range(n_chord):
            t_local = j / sr
            # Smooth fade-in and fade-out per chord so transitions never click
            env = math.sin(math.pi * j / n_chord) ** 0.55
            # Soft gentle pulse
            pulse = 0.88 + 0.12 * math.sin(two_pi * 0.5 * t_local)
            # Soft arpeggio bell accent on beat 0 and beat 2
            arp_l = 0.0
            arp_r = 0.0
            if t_local < 1.2:
                a_env = math.exp(-t_local * 3.5) * min(1.0, t_local / 0.02)
                arp_l = 0.16 * a_env * math.sin(w4 * 2.0 * j)
            if 2.0 <= t_local < 3.2:
                t2 = t_local - 2.0
                a_env = math.exp(-t2 * 3.8) * min(1.0, t2 / 0.02)
                arp_r = 0.14 * a_env * math.sin(w3 * 2.0 * j)

            bass = 0.30 * math.sin(w0 * j) + 0.12 * math.sin(2.0 * w0 * j)
            mid = 0.22 * math.sin(w1 * j) + 0.18 * math.sin(w2 * j)
            top_l = 0.16 * math.sin(w3 * j) + 0.14 * math.sin(w4 * j)
            top_r = 0.16 * math.sin(w3_r * j) + 0.14 * math.sin(w4_r * j)

            sig_l = (bass + mid + top_l) * env * pulse + arp_l
            sig_r = (bass + mid + top_r) * env * pulse + arp_r

            sl = int(max(-1.0, min(1.0, sig_l * 0.42)) * 32767)
            sr_val = int(max(-1.0, min(1.0, sig_r * 0.42)) * 32767)
            struct.pack_into("<hh", loop_buf, (base_offset + j) * 4, sl, sr_val)

    # Tile loop to cover full duration with smooth fade-in and fade-out
    total_samples = int(dur * sr)
    full_buf = bytearray()
    reps = (total_samples // n_loop) + 1
    for _ in range(reps):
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
# Visuals: High-Polish Dark-Slate Glassmorphism UI & Motion Graphics Layers
# ---------------------------------------------------------------------------
def draw_rounded_rect(
    draw: ImageDraw.ImageDraw,
    xy: Tuple[int, int, int, int],
    radius: int,
    fill: Optional[Tuple[int, ...]] = None,
    outline: Optional[Tuple[int, ...]] = None,
    width: int = 1,
) -> None:
    draw.rounded_rectangle(xy, radius=radius, fill=fill, outline=outline, width=width)


def make_dark_slate_bg(theme_rgb: Tuple[int, int, int], accent_rgb: Tuple[int, int, int]) -> Image.Image:
    """Create a rich dark-slate gradient background with soft theme radial glow and subtle grid."""
    bg = Image.new("RGBA", (WIDTH, HEIGHT), (11, 17, 32, 255))
    draw = ImageDraw.Draw(bg)

    # Vertical deep slate gradient
    for y in range(0, HEIGHT, 4):
        ratio = y / HEIGHT
        r = int(10 + 9 * ratio)
        g = int(16 + 12 * ratio)
        b = int(30 + 18 * ratio)
        draw.rectangle((0, y, WIDTH, y + 4), fill=(r, g, b, 255))

    # Subtle architectural grid
    grid_layer = Image.new("RGBA", (WIDTH, HEIGHT), (0, 0, 0, 0))
    gdraw = ImageDraw.Draw(grid_layer)
    for x in range(0, WIDTH, 80):
        gdraw.line([(x, 0), (x, HEIGHT)], fill=(148, 163, 184, 14), width=1)
    for y in range(0, HEIGHT, 80):
        gdraw.line([(0, y), (WIDTH, y)], fill=(148, 163, 184, 14), width=1)
    bg = Image.alpha_composite(bg, grid_layer)

    # Ambient theme radial glows (top-left and bottom-right)
    glow = Image.new("RGBA", (WIDTH, HEIGHT), (0, 0, 0, 0))
    gl_draw = ImageDraw.Draw(glow)
    gl_draw.ellipse((-220, -180, 760, 680), fill=(*theme_rgb, 55))
    gl_draw.ellipse((1240, 480, 2180, 1340), fill=(*accent_rgb, 42))
    glow = glow.filter(ImageFilter.GaussianBlur(radius=110))
    bg = Image.alpha_composite(bg, glow)
    return bg


def load_portrait_square(img_path: Optional[Path], size: int) -> Image.Image:
    """Load speaker portrait and center-crop to a square, with graceful fallback."""
    if img_path and img_path.exists():
        try:
            im = Image.open(img_path).convert("RGBA")
            w, h = im.size
            side = min(w, h)
            left = (w - side) // 2
            top = max(0, int((h - side) * 0.25))  # bias slightly upward for faces
            im = im.crop((left, top, left + side, top + side))
            return im.resize((size, size), Image.Resampling.LANCZOS)
        except Exception:
            pass

    # Fallback stylized silhouette avatar
    im = Image.new("RGBA", (size, size), (30, 41, 59, 255))
    d = ImageDraw.Draw(im)
    d.ellipse((size * 0.30, size * 0.20, size * 0.70, size * 0.60), fill=(100, 116, 139, 255))
    d.ellipse((size * 0.15, size * 0.58, size * 0.85, size * 1.15), fill=(71, 85, 105, 255))
    return im


def paste_circular_avatar(
    canvas: Image.Image,
    img_path: Optional[Path],
    center_x: int,
    center_y: int,
    diameter: int,
    ring_color: Tuple[int, int, int],
    active: bool = False,
) -> None:
    """Paste a circular speaker avatar with optional glowing ring."""
    avatar = load_portrait_square(img_path, diameter)
    mask = Image.new("L", (diameter, diameter), 0)
    ImageDraw.Draw(mask).ellipse((0, 0, diameter - 1, diameter - 1), fill=255)

    x0 = center_x - diameter // 2
    y0 = center_y - diameter // 2

    if active:
        glow = Image.new("RGBA", (diameter + 44, diameter + 44), (0, 0, 0, 0))
        ImageDraw.Draw(glow).ellipse((12, 12, diameter + 32, diameter + 32), fill=(*ring_color, 130))
        glow = glow.filter(ImageFilter.GaussianBlur(radius=14))
        canvas.alpha_composite(glow, (x0 - 22, y0 - 22))

    canvas.paste(avatar, (x0, y0), mask)
    d = ImageDraw.Draw(canvas)
    ring_w = 6 if active else 3
    ring_rgba = (*ring_color, 255) if active else (148, 163, 184, 150)
    d.ellipse((x0 - 2, y0 - 2, x0 + diameter + 2, y0 + diameter + 2), outline=ring_rgba, width=ring_w)


def draw_top_header(
    canvas: Image.Image,
    station_id: int,
    title: str,
    subtitle: str,
    scene_idx: int,
    total_scenes: int,
    theme_rgb: Tuple[int, int, int],
    accent_rgb: Tuple[int, int, int],
) -> None:
    """Draw sleek glassmorphism top header bar with station badge & scene step dots."""
    draw = ImageDraw.Draw(canvas)
    # Frosted top bar
    draw_rounded_rect(
        draw,
        (48, 28, WIDTH - 48, 120),
        radius=20,
        fill=(15, 23, 42, 205),
        outline=(255, 255, 255, 34),
        width=2,
    )

    # Station badge pill
    badge_text = f"STATION {station_id}"
    f_badge = get_font("bold", 24)
    bw = int(text_width(draw, badge_text, f_badge)) + 40
    draw_rounded_rect(draw, (68, 46, 68 + bw, 102), radius=14, fill=(*theme_rgb, 240))
    draw.text((68 + 20, 56), badge_text, font=f_badge, fill=(9, 15, 28, 255))

    # Title + subtitle
    f_title = get_font("bold", 30)
    f_sub = get_font("medium", 20)
    title_x = 68 + bw + 24
    max_title_w = WIDTH - title_x - 260
    title_lines = wrap_thai_text(draw, title, f_title, max_title_w, max_lines=1)
    draw.text((title_x, 38), title_lines[0] if title_lines else title, font=f_title, fill=(248, 250, 252, 255))
    draw.text((title_x, 80), subtitle, font=f_sub, fill=(*accent_rgb, 235))

    # Scene step dots on top right
    dot_r = 7
    gap = 24
    total_w = total_scenes * gap
    start_x = WIDTH - 76 - total_w
    cy = 74
    for i in range(total_scenes):
        cx = start_x + i * gap
        if i == scene_idx:
            draw.rounded_rectangle((cx - 12, cy - dot_r, cx + 12, cy + dot_r), radius=7, fill=(*accent_rgb, 255))
        elif i < scene_idx:
            draw.ellipse((cx - dot_r, cy - dot_r, cx + dot_r, cy + dot_r), fill=(*theme_rgb, 210))
        else:
            draw.ellipse((cx - dot_r, cy - dot_r, cx + dot_r, cy + dot_r), fill=(148, 163, 184, 90))


def draw_subtitle_bar(
    canvas: Image.Image,
    speaker_name: str,
    narration: str,
    theme_rgb: Tuple[int, int, int],
    accent_rgb: Tuple[int, int, int],
) -> None:
    """Draw readable bottom Thai subtitle bar in dark glassmorphism style."""
    draw = ImageDraw.Draw(canvas)
    bar_x0, bar_y0, bar_x1, bar_y1 = 72, HEIGHT - 178, WIDTH - 72, HEIGHT - 34
    draw_rounded_rect(
        draw,
        (bar_x0, bar_y0, bar_x1, bar_y1),
        radius=22,
        fill=(9, 14, 27, 224),
        outline=(*theme_rgb, 140),
        width=2,
    )

    # Speaker name pill anchored on top edge of subtitle bar
    f_spk = get_font("bold", 22)
    spk_w = int(text_width(draw, speaker_name, f_spk)) + 38
    draw_rounded_rect(
        draw,
        (bar_x0 + 28, bar_y0 - 22, bar_x0 + 28 + spk_w, bar_y0 + 22),
        radius=12,
        fill=(*theme_rgb, 250),
    )
    draw.text((bar_x0 + 47, bar_y0 - 15), speaker_name, font=f_spk, fill=(9, 15, 28, 255))

    # Wrapped Thai narration (up to 2 crisp lines)
    f_sub = get_font("semibold", 32)
    lines = wrap_thai_text(draw, narration, f_sub, (bar_x1 - bar_x0) - 72, max_lines=2)
    if len(lines) == 1:
        y_start = bar_y0 + 50
    else:
        y_start = bar_y0 + 30
    for idx, line in enumerate(lines):
        draw.text((bar_x0 + 36, y_start + idx * 48), line, font=f_sub, fill=(248, 250, 252, 255))


def render_flow_overlay_png(
    out_png: Path,
    spec: Dict[str, Any],
    scene: Dict[str, Any],
    scene_idx: int,
    active_speaker: Dict[str, Any],
    theme_rgb: Tuple[int, int, int],
    accent_rgb: Tuple[int, int, int],
) -> None:
    """Render transparent RGBA overlay for a Google Flow Veo 3 video clip scene."""
    canvas = Image.new("RGBA", (WIDTH, HEIGHT), (0, 0, 0, 0))
    draw = ImageDraw.Draw(canvas)

    # Subtle bottom gradient vignette so subtitles always pop over bright Flow footage
    for i in range(280):
        alpha = int(195 * (i / 280) ** 1.4)
        y = HEIGHT - 280 + i
        draw.line([(0, y), (WIDTH, y)], fill=(9, 14, 27, alpha))

    draw_top_header(
        canvas,
        int(spec.get("station_id", 1)),
        spec.get("title", ""),
        spec.get("subtitle", ""),
        scene_idx,
        len(spec.get("scenes", [])),
        theme_rgb,
        accent_rgb,
    )

    # Sleek lower-third speaker badge above subtitle bar
    badge_x0, badge_y0, badge_x1, badge_y1 = 72, HEIGHT - 286, 650, HEIGHT - 196
    draw_rounded_rect(
        draw,
        (badge_x0, badge_y0, badge_x1, badge_y1),
        radius=18,
        fill=(15, 23, 42, 210),
        outline=(*accent_rgb, 150),
        width=2,
    )
    img_path = PROJECT_ROOT / active_speaker.get("image", "") if active_speaker.get("image") else None
    paste_circular_avatar(canvas, img_path, badge_x0 + 48, badge_y0 + 45, 68, accent_rgb, active=True)

    f_name = get_font("bold", 26)
    f_role = get_font("medium", 20)
    draw.text((badge_x0 + 98, badge_y0 + 14), active_speaker.get("name", ""), font=f_name, fill=(248, 250, 252, 255))
    draw.text((badge_x0 + 98, badge_y0 + 50), active_speaker.get("role", ""), font=f_role, fill=(*accent_rgb, 240))

    draw_subtitle_bar(
        canvas,
        active_speaker.get("name", ""),
        scene.get("narration", ""),
        theme_rgb,
        accent_rgb,
    )
    canvas.save(out_png)


def render_motion_scene_layers(
    ui_png: Path,
    portrait_cutout_box: List[int],
    spec: Dict[str, Any],
    scene: Dict[str, Any],
    scene_idx: int,
    active_speaker: Dict[str, Any],
    other_speakers: List[Dict[str, Any]],
    theme_rgb: Tuple[int, int, int],
    accent_rgb: Tuple[int, int, int],
    poster_out: Optional[Path] = None,
) -> Tuple[Tuple[int, int, int, int], Tuple[int, int]]:
    """
    Render the dark-slate glassmorphism scene UI layer with a transparent cutout window
    for the FFmpeg 30fps Ken Burns animated speaker portrait.
    Returns:
      - portrait_rect: (x, y, w, h) where FFmpeg places the Ken Burns portrait
      - eq_pos: (x, y) where FFmpeg overlays the live audio equalizer bars
    """
    scene_type = scene.get("type", "infographic")
    heading = scene.get("heading", "")
    bullets = scene.get("bullets", []) or []
    narration = scene.get("narration", "")

    canvas = make_dark_slate_bg(theme_rgb, accent_rgb)
    draw = ImageDraw.Draw(canvas)

    draw_top_header(
        canvas,
        int(spec.get("station_id", 1)),
        spec.get("title", ""),
        spec.get("subtitle", ""),
        scene_idx,
        len(spec.get("scenes", [])),
        theme_rgb,
        accent_rgb,
    )

    # Portrait cutout coordinates (left hero card)
    # Using a clean 480x480 rounded-square frame for active speaker
    px, py, pw, ph = 92, 178, 460, 460
    portrait_rect = (px, py, pw, ph)
    eq_pos = (px + 26, py + ph + 106)

    # Active speaker glassmorphism card container on the left
    draw_rounded_rect(
        draw,
        (68, 154, 576, HEIGHT - 208),
        radius=28,
        fill=(15, 23, 42, 195),
        outline=(*theme_rgb, 150),
        width=2,
    )

    # Outer glowing aura around the portrait frame
    glow = Image.new("RGBA", (WIDTH, HEIGHT), (0, 0, 0, 0))
    ImageDraw.Draw(glow).rounded_rectangle(
        (px - 8, py - 8, px + pw + 8, py + ph + 8),
        radius=30,
        outline=(*accent_rgb, 170),
        width=10,
    )
    glow = glow.filter(ImageFilter.GaussianBlur(radius=12))
    canvas = Image.alpha_composite(canvas, glow)
    draw = ImageDraw.Draw(canvas)

    # Active speaker name & role below portrait
    f_sname = get_font("bold", 29)
    f_srole = get_font("medium", 21)
    draw.text((px + 8, py + ph + 18), active_speaker.get("name", ""), font=f_sname, fill=(248, 250, 252, 255))
    draw.text((px + 8, py + ph + 60), active_speaker.get("role", ""), font=f_srole, fill=(*accent_rgb, 240))

    # Small "SPEAKING" badge next to equalizer slot (vector dot, no tofu glyph)
    f_live = get_font("bold", 16)
    dark_tint = (int(theme_rgb[0] * 0.16 + 15), int(theme_rgb[1] * 0.16 + 23), int(theme_rgb[2] * 0.16 + 38), 255)
    draw_rounded_rect(draw, (px + 220, py + ph + 110, px + 352, py + ph + 142), radius=10, fill=dark_tint, outline=(*accent_rgb, 190), width=2)
    draw.ellipse((px + 234, py + ph + 120, px + 246, py + ph + 132), fill=(*accent_rgb, 255))
    draw.text((px + 255, py + ph + 115), "SPEAKING", font=f_live, fill=(*accent_rgb, 255))

    # Co-speaker mini badge in top-right of left card (if 2+ speakers)
    if other_speakers:
        co = other_speakers[0]
        co_img = PROJECT_ROOT / co.get("image", "") if co.get("image") else None
        paste_circular_avatar(canvas, co_img, px + pw - 36, py + ph + 126, 62, (148, 163, 184), active=False)

    # ---------------- RIGHT CONTENT PANEL ----------------
    rx0, ry0, rx1, ry1 = 616, 154, WIDTH - 68, HEIGHT - 208
    if scene_type == "highlight":
        # Dramatic glowing callout banner layout
        draw_rounded_rect(
            draw,
            (rx0, ry0, rx1, ry1),
            radius=28,
            fill=(15, 23, 42, 210),
            outline=(*accent_rgb, 185),
            width=3,
        )
        # Top accent ribbon (crisp vector star/diamond + bold label)
        draw_rounded_rect(draw, (rx0 + 44, ry0 + 38, rx0 + 286, ry0 + 82), radius=14, fill=(*theme_rgb, 240))
        draw.polygon([(rx0 + 70, ry0 + 50), (rx0 + 80, ry0 + 60), (rx0 + 70, ry0 + 70), (rx0 + 60, ry0 + 60)], fill=(9, 15, 28, 255))
        draw.text((rx0 + 92, ry0 + 45), "KEY HIGHLIGHT", font=get_font("bold", 22), fill=(9, 15, 28, 255))

        f_head = get_font("bold", 50)
        h_lines = wrap_thai_text(draw, heading, f_head, (rx1 - rx0) - 96, max_lines=2)
        hy = ry0 + 114
        for ln in h_lines:
            draw.text((rx0 + 44, hy), ln, font=f_head, fill=(248, 250, 252, 255))
            hy += 72

        # Glowing divider
        draw.rounded_rectangle((rx0 + 44, hy + 14, rx0 + 220, hy + 20), radius=3, fill=(*accent_rgb, 255))

        # Highlight cards for bullets
        by = hy + 52
        f_bul = get_font("semibold", 30)
        for idx, b in enumerate(bullets[:3]):
            card_h = 96
            draw_rounded_rect(
                draw,
                (rx0 + 44, by, rx1 - 44, by + card_h),
                radius=18,
                fill=(30, 41, 59, 200),
                outline=(*theme_rgb, 110),
                width=2,
            )
            # Accent left bar
            draw.rounded_rectangle((rx0 + 44, by + 16, rx0 + 54, by + card_h - 16), radius=4, fill=(*accent_rgb, 255))
            blines = wrap_thai_text(draw, b, f_bul, (rx1 - rx0) - 160, max_lines=2)
            ty = by + (28 if len(blines) == 1 else 12)
            for bl in blines:
                draw.text((rx0 + 78, ty), bl, font=f_bul, fill=(241, 245, 249, 255))
                ty += 38
            by += card_h + 20

    elif scene_type == "flow_or_speakers":
        # Intro / Outro Hero Card (when Flow clip is not yet dropped in)
        draw_rounded_rect(
            draw,
            (rx0, ry0, rx1, ry1),
            radius=28,
            fill=(15, 23, 42, 200),
            outline=(255, 255, 255, 38),
            width=2,
        )
        tag = "INTRO · แนะนำฐานการเรียนรู้" if scene.get("id") == "intro" else "SUMMARY · สรุปและชวนลงมือปฏิบัติ"
        f_tag = get_font("bold", 22)
        tw = int(text_width(draw, tag, f_tag)) + 44
        tag_bg = (int(theme_rgb[0] * 0.18 + 14), int(theme_rgb[1] * 0.18 + 22), int(theme_rgb[2] * 0.18 + 38), 255)
        draw_rounded_rect(draw, (rx0 + 44, ry0 + 38, rx0 + 44 + tw, ry0 + 82), radius=14, fill=tag_bg, outline=(*accent_rgb, 210), width=2)
        draw.text((rx0 + 66, ry0 + 45), tag, font=f_tag, fill=(*accent_rgb, 255))

        f_head = get_font("bold", 48)
        h_lines = wrap_thai_text(draw, heading, f_head, (rx1 - rx0) - 92, max_lines=2)
        hy = ry0 + 114
        for ln in h_lines:
            draw.text((rx0 + 44, hy), ln, font=f_head, fill=(248, 250, 252, 255))
            hy += 70

        # Bullet pills
        by = hy + 36
        f_bul = get_font("semibold", 29)
        for idx, b in enumerate(bullets[:4]):
            draw_rounded_rect(
                draw,
                (rx0 + 44, by, rx1 - 44, by + 84),
                radius=16,
                fill=(30, 41, 59, 190),
                outline=(255, 255, 255, 28),
                width=1,
            )
            # Vector checkmark inside accent circle (no missing font glyph)
            draw.ellipse((rx0 + 66, by + 22, rx0 + 106, by + 62), fill=(*theme_rgb, 235))
            draw.line(
                [(rx0 + 76, by + 43), (rx0 + 83, by + 50), (rx0 + 97, by + 34)],
                fill=(9, 15, 28, 255),
                width=4,
                joint="curve",
            )
            blines = wrap_thai_text(draw, b, f_bul, (rx1 - rx0) - 185, max_lines=2)
            ty = by + (22 if len(blines) == 1 else 8)
            for bl in blines:
                draw.text((rx0 + 126, ty), bl, font=f_bul, fill=(241, 245, 249, 255))
                ty += 35
            by += 102

    else:
        # Infographic numbered step cards
        draw_rounded_rect(
            draw,
            (rx0, ry0, rx1, ry1),
            radius=28,
            fill=(15, 23, 42, 200),
            outline=(255, 255, 255, 38),
            width=2,
        )
        f_head = get_font("bold", 44)
        h_lines = wrap_thai_text(draw, heading, f_head, (rx1 - rx0) - 88, max_lines=2)
        hy = ry0 + 38
        for ln in h_lines:
            draw.text((rx0 + 44, hy), ln, font=f_head, fill=(248, 250, 252, 255))
            hy += 62

        # Numbered step cards (01, 02, 03, 04)
        by = hy + 26
        n_bul = max(1, min(len(bullets), 4))
        avail_h = (ry1 - 36) - by
        card_gap = 18
        card_h = min(116, max(82, (avail_h - card_gap * (n_bul - 1)) // n_bul))
        f_num = get_font("bold", 28)
        f_bul = get_font("semibold", 28)

        for idx, b in enumerate(bullets[:4]):
            draw_rounded_rect(
                draw,
                (rx0 + 44, by, rx1 - 44, by + card_h),
                radius=18,
                fill=(30, 41, 59, 205),
                outline=(*theme_rgb, 95),
                width=2,
            )
            # Number badge
            nb_y0 = by + (card_h - 54) // 2
            draw_rounded_rect(
                draw,
                (rx0 + 66, nb_y0, rx0 + 128, nb_y0 + 54),
                radius=14,
                fill=(*theme_rgb, 235),
            )
            draw.text((rx0 + 78, nb_y0 + 8), f"0{idx + 1}", font=f_num, fill=(9, 15, 28, 255))

            blines = wrap_thai_text(draw, b, f_bul, (rx1 - rx0) - 210, max_lines=2)
            ty = by + ((card_h - len(blines) * 38) // 2)
            for bl in blines:
                draw.text((rx0 + 150, ty), bl, font=f_bul, fill=(241, 245, 249, 255))
                ty += 38
            by += card_h + card_gap

    # Bottom Thai subtitle bar
    draw_subtitle_bar(
        canvas,
        active_speaker.get("name", ""),
        narration,
        theme_rgb,
        accent_rgb,
    )

    # Save poster image (with the portrait composited in!) if requested
    if poster_out is not None:
        poster = canvas.copy()
        img_path = PROJECT_ROOT / active_speaker.get("image", "") if active_speaker.get("image") else None
        port_img = load_portrait_square(img_path, pw)
        pmask = Image.new("L", (pw, ph), 0)
        ImageDraw.Draw(pmask).rounded_rectangle((0, 0, pw - 1, ph - 1), radius=24, fill=255)
        poster.paste(port_img, (px, py), pmask)
        ImageDraw.Draw(poster).rounded_rectangle((px, py, px + pw, py + ph), radius=24, outline=(*accent_rgb, 240), width=4)
        poster.convert("RGB").save(poster_out, "JPEG", quality=92, optimize=True)

    # Punch transparent rounded-rectangle hole in UI canvas so FFmpeg Ken Burns portrait shows through
    alpha = canvas.split()[3]
    cut_mask = Image.new("L", (pw, ph), 255)
    ImageDraw.Draw(cut_mask).rounded_rectangle((0, 0, pw - 1, ph - 1), radius=24, fill=0)
    alpha.paste(cut_mask, (px, py))
    canvas.putalpha(alpha)

    # Crisp glowing border around the cutout
    ImageDraw.Draw(canvas).rounded_rectangle(
        (px, py, px + pw, py + ph),
        radius=24,
        outline=(*accent_rgb, 240),
        width=4,
    )

    canvas.save(ui_png)
    return portrait_rect, eq_pos


# ---------------------------------------------------------------------------
# SRT Subtitle Writer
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
# Scene Video Builders (FFmpeg)
# ---------------------------------------------------------------------------
def build_flow_scene_clip(
    flow_clip_path: Path,
    overlay_png: Path,
    duration: float,
    out_mp4: Path,
) -> None:
    """Scale/crop Google Flow Veo 3 clip to 1920x1080@30fps, overlay Thai UI, mute clip audio."""
    fade_out_st = max(0.0, duration - 0.35)
    fc = (
        f"[0:v]scale={WIDTH}:{HEIGHT}:force_original_aspect_ratio=increase,"
        f"crop={WIDTH}:{HEIGHT},fps={FPS},trim=0:{duration:.3f},setpts=PTS-STARTPTS,"
        f"format=rgba[bg];"
        f"[bg][1:v]overlay=0:0:shortest=1,"
        f"fade=t=in:st=0:d=0.35,fade=t=out:st={fade_out_st:.3f}:d=0.35,"
        f"format=yuv420p[v]"
    )
    run_cmd([
        "ffmpeg", "-y",
        "-stream_loop", "-1", "-i", str(flow_clip_path),
        "-loop", "1", "-t", f"{duration:.3f}", "-i", str(overlay_png),
        "-filter_complex", fc,
        "-map", "[v]", "-an",
        "-t", f"{duration:.3f}",
        "-c:v", "libx264", "-preset", "ultrafast", "-crf", "18",
        "-pix_fmt", "yuv420p", "-r", str(FPS),
        str(out_mp4),
    ])


def build_motion_scene_clip(
    portrait_img_path: Path,
    ui_png: Path,
    audio_wav: Path,
    portrait_rect: Tuple[int, int, int, int],
    eq_pos: Tuple[int, int],
    accent_hex: str,
    duration: float,
    out_mp4: Path,
) -> None:
    """
    Composite a 1920x1080@30fps motion-graphics scene in FFmpeg:
      - Smooth 30fps Ken Burns zoom on the 3D Pixar speaker portrait
      - Crisp dark-slate glassmorphism UI & Thai typography overlay
      - Live reactive audio equalizer waveform next to speaker badge
      - Smooth fade-in/out transitions
    """
    px, py, pw, ph = portrait_rect
    eq_x, eq_y = eq_pos
    n_frames = max(1, int(round(duration * FPS)))
    fade_out_st = max(0.0, duration - 0.35)
    eq_color = accent_hex.strip().lstrip("#")
    if len(eq_color) != 6:
        eq_color = "34d399"

    # Pre-square-crop portrait so zoompan stays distortion-free and crisp
    sq_portrait = portrait_img_path.parent / f"sq_{out_mp4.stem}.png"
    load_portrait_square(portrait_img_path if portrait_img_path.exists() else None, 640).save(sq_portrait)

    fc = (
        f"color=c=0x0b1120:s={WIDTH}x{HEIGHT}:r={FPS}:d={duration:.3f}[base];"
        f"[0:v]zoompan=z='min(zoom+0.00045,1.09)':"
        f"x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':"
        f"d={n_frames}:s={pw}x{ph}:fps={FPS}[port];"
        f"[base][port]overlay={px}:{py}:shortest=1[with_port];"
        f"[with_port][1:v]overlay=0:0:shortest=1[with_ui];"
        f"[2:a]showwaves=s=185x36:mode=cline:rate={FPS}:colors=0x{eq_color}@0.92:scale=sqrt,"
        f"format=rgba[eq];"
        f"[with_ui][eq]overlay={eq_x}:{eq_y}:shortest=1,"
        f"fade=t=in:st=0:d=0.35,fade=t=out:st={fade_out_st:.3f}:d=0.35,"
        f"format=yuv420p[v]"
    )

    run_cmd([
        "ffmpeg", "-y",
        "-i", str(sq_portrait),
        "-loop", "1", "-t", f"{duration:.3f}", "-i", str(ui_png),
        "-i", str(audio_wav),
        "-filter_complex", fc,
        "-map", "[v]", "-an",
        "-t", f"{duration:.3f}",
        "-c:v", "libx264", "-preset", "ultrafast", "-crf", "18",
        "-pix_fmt", "yuv420p", "-r", str(FPS),
        str(out_mp4),
    ])


# ---------------------------------------------------------------------------
# Main Pipeline
# ---------------------------------------------------------------------------
def render_station(spec_path: Path) -> None:
    t0 = time.time()
    spec = json.loads(spec_path.read_text(encoding="utf-8"))

    station_id = int(spec["station_id"])
    theme_hex = spec.get("theme_color", "#10b981")
    accent_hex = spec.get("accent_color", "#34d399")
    theme_rgb = hex_to_rgb(theme_hex, (16, 185, 129))
    accent_rgb = hex_to_rgb(accent_hex, (52, 211, 153))

    speakers_list: List[Dict[str, Any]] = spec.get("speakers", [])
    speakers_by_id = {s["id"]: s for s in speakers_list}
    speaker_idx_by_id = {s["id"]: i for i, s in enumerate(speakers_list)}
    flow_slots: Dict[str, str] = spec.get("flow_slots", {}) or {}
    scenes: List[Dict[str, Any]] = spec.get("scenes", [])
    if not scenes:
        raise ValueError(f"No scenes defined in {spec_path}")

    out_dir = PROJECT_ROOT / "assets" / "videos"
    out_dir.mkdir(parents=True, exist_ok=True)
    out_mp4 = out_dir / f"station{station_id}_preview.mp4"
    out_poster = out_dir / f"station{station_id}_poster.jpg"
    out_srt = out_dir / f"station{station_id}_preview.srt"

    print(f"[Station {station_id}] Rendering {len(scenes)} scenes from {spec_path.name} ...")

    with tempfile.TemporaryDirectory(prefix=f"omkoi_st{station_id}_") as tmp_str:
        tmp = Path(tmp_str)

        # Pass 1: Synthesize voiceover for every scene & compute balanced scene durations (~55-65s)
        raw_audio_info: List[Tuple[Path, float, bool, float]] = []
        any_real_speech = False
        for i, sc in enumerate(scenes):
            spk_id = sc.get("speaker_id", speakers_list[0]["id"] if speakers_list else "s1")
            spk = speakers_by_id.get(spk_id, speakers_list[0] if speakers_list else {"gender": "female"})
            spk_idx = speaker_idx_by_id.get(spk_id, i)
            target = float(sc.get("target_sec", 10.0))
            wav, raw_dur, is_real = synthesize_tts_scene(
                sc.get("narration", ""),
                spk.get("gender", "female"),
                spk_idx,
                target,
                tmp,
                i,
            )
            any_real_speech = any_real_speech or is_real
            raw_audio_info.append((wav, raw_dur, is_real, target))

        # Balance scene durations to land smoothly inside 55-65 seconds
        scene_durs: List[float] = []
        for _, raw_dur, is_real, target in raw_audio_info:
            if is_real:
                # Give 0.7s breathing room around real speech, bounded near target
                d = max(target * 0.85, raw_dur + 0.75)
                d = min(d, max(target * 1.25, raw_dur + 0.5))
            else:
                d = target
            scene_durs.append(round(d, 2))

        total_dur = sum(scene_durs)
        if total_dur < 55.0:
            scale = 58.0 / total_dur
            scene_durs = [round(d * scale, 2) for d in scene_durs]
        elif total_dur > 65.0:
            scale = 63.0 / total_dur
            scene_durs = [round(d * scale, 2) for d in scene_durs]
        total_dur = sum(scene_durs)

        if not any_real_speech:
            print(
                "  [Note] Local TTS engine unavailable in current environment; using clean ambient + chime audio bed.\n"
                "         Run `bash scripts/video_pipeline/rebuild_all.sh` in macOS Terminal for full Thai voiceover."
            )

        # Pass 2: Fit each scene audio, render visuals, and build per-scene MP4 clips
        fitted_wavs: List[Path] = []
        scene_clips: List[Path] = []
        srt_entries: List[Tuple[float, float, str, str]] = []
        cursor = 0.0
        poster_saved = False

        for i, sc in enumerate(scenes):
            raw_wav, raw_dur, _, _ = raw_audio_info[i]
            dur = scene_durs[i]
            fit_wav = tmp / f"voice_fit_{i:02d}.wav"
            pad_or_fit_audio(raw_wav, raw_dur, dur, fit_wav)
            fitted_wavs.append(fit_wav)

            spk_id = sc.get("speaker_id", speakers_list[0]["id"] if speakers_list else "s1")
            active_spk = speakers_by_id.get(spk_id, speakers_list[0] if speakers_list else {"name": "วิทยากร", "role": ""})
            other_spks = [s for s in speakers_list if s["id"] != active_spk.get("id")]

            srt_entries.append((cursor, cursor + dur, active_spk.get("name", ""), sc.get("narration", "")))
            cursor += dur

            # Check if Google Flow Veo 3 clip exists for this scene's flow_slot
            slot_key = sc.get("flow_slot")
            flow_clip: Optional[Path] = None
            if slot_key and slot_key in flow_slots:
                cand = PROJECT_ROOT / flow_slots[slot_key]
                if cand.exists() and cand.stat().st_size > 10_000:
                    flow_clip = cand

            clip_out = tmp / f"scene_{i:02d}.mp4"
            if flow_clip is not None:
                print(f"  Scene {i + 1}/{len(scenes)} ({sc.get('id')}): Google Flow clip -> {flow_clip.name} ({dur:.1f}s)")
                ov_png = tmp / f"flow_ov_{i:02d}.png"
                render_flow_overlay_png(ov_png, spec, sc, i, active_spk, theme_rgb, accent_rgb)
                build_flow_scene_clip(flow_clip, ov_png, dur, clip_out)
                if not poster_saved:
                    # Extract poster frame from first Flow scene
                    run_cmd([
                        "ffmpeg", "-y", "-ss", "1.0", "-i", str(clip_out),
                        "-vframes", "1", "-q:v", "2", str(out_poster),
                    ])
                    poster_saved = True
            else:
                print(f"  Scene {i + 1}/{len(scenes)} ({sc.get('id')}): Motion Graphics [{sc.get('type')}] ({dur:.1f}s)")
                ui_png = tmp / f"ui_{i:02d}.png"
                p_out = out_poster if not poster_saved else None
                port_rect, eq_pos = render_motion_scene_layers(
                    ui_png,
                    [],
                    spec,
                    sc,
                    i,
                    active_spk,
                    other_spks,
                    theme_rgb,
                    accent_rgb,
                    poster_out=p_out,
                )
                if p_out is not None:
                    poster_saved = True
                port_img = PROJECT_ROOT / active_spk.get("image", "") if active_spk.get("image") else tmp / "missing.png"
                build_motion_scene_clip(
                    port_img,
                    ui_png,
                    fit_wav,
                    port_rect,
                    eq_pos,
                    accent_hex,
                    dur,
                    clip_out,
                )
            scene_clips.append(clip_out)

        # Pass 3: Concatenate scene videos & voiceovers, synthesize ambient music, add top progress bar & final encode
        v_concat_txt = tmp / "v_concat.txt"
        v_concat_txt.write_text("\n".join(f"file '{c.resolve()}'" for c in scene_clips), encoding="utf-8")
        a_concat_txt = tmp / "a_concat.txt"
        a_concat_txt.write_text("\n".join(f"file '{w.resolve()}'" for w in fitted_wavs), encoding="utf-8")

        voice_all = tmp / "voice_all.wav"
        run_cmd(["ffmpeg", "-y", "-f", "concat", "-safe", "0", "-i", str(a_concat_txt), "-c", "copy", str(voice_all)])

        music_wav = tmp / "ambient_music.wav"
        generate_ambient_music(music_wav, total_dur)

        # Mix voiceover + ambient music (-22 dB under real speech; -12 dB when ambient-only fallback)
        music_vol = "-22dB" if any_real_speech else "-12dB"
        accent_clean = accent_hex.strip().lstrip("#")
        if len(accent_clean) != 6:
            accent_clean = "34d399"

        final_fc = (
            f"color=c=0x{accent_clean}:s={WIDTH}x6:r={FPS}:d={total_dur:.3f}[pbar];"
            f"[0:v][pbar]overlay=x='-W+(W*t/{total_dur:.3f})':y=0:shortest=1[vout];"
            f"[1:a]aformat=channel_layouts=stereo,volume=1.0[va];"
            f"[2:a]volume={music_vol}[ma];"
            f"[va][ma]amix=inputs=2:duration=first:dropout_transition=2:normalize=0,"
            f"alimiter=limit=0.95[aout]"
        )

        run_cmd([
            "ffmpeg", "-y",
            "-f", "concat", "-safe", "0", "-i", str(v_concat_txt),
            "-i", str(voice_all),
            "-i", str(music_wav),
            "-filter_complex", final_fc,
            "-map", "[vout]", "-map", "[aout]",
            "-c:v", "libx264", "-pix_fmt", "yuv420p", "-preset", "fast", "-crf", "22",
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
        f"[Station {station_id}] DONE in {elapsed:.1f}s -> "
        f"{out_mp4.relative_to(PROJECT_ROOT)} ({final_dur:.1f}s, {size_mb:.2f} MB), "
        f"{out_poster.relative_to(PROJECT_ROOT)}, {out_srt.relative_to(PROJECT_ROOT)}"
    )


def main() -> None:
    if len(sys.argv) < 2:
        print("Usage: python3 scripts/video_pipeline/render_station_video.py <path/to/stationN.json>")
        sys.exit(1)
    spec_path = Path(sys.argv[1]).resolve()
    if not spec_path.exists():
        print(f"Error: spec file not found: {spec_path}", file=sys.stderr)
        sys.exit(1)
    render_station(spec_path)


if __name__ == "__main__":
    main()
