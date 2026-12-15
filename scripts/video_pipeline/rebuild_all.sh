#!/usr/bin/env bash
# Rebuild all 4 station preview videos (1080p MP4 + poster JPG + Thai SRT)
# Run this after dropping Google Flow (Veo 3) animated clips into assets/videos/flow_clips/
# or after editing scripts/video_pipeline/specs/station{1..4}.json.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"
RENDERER="${SCRIPT_DIR}/render_station_video.py"
SPECS_DIR="${SCRIPT_DIR}/specs"

echo "============================================================"
echo "  Omkoi xAIoT 2027 — Hybrid Station Video Pipeline Rebuild"
echo "  Project Root : ${PROJECT_ROOT}"
echo "  Flow Clips   : ${PROJECT_ROOT}/assets/videos/flow_clips/"
echo "============================================================"

FOUND=0
for n in 1 2 3 4; do
  SPEC="${SPECS_DIR}/station${n}.json"
  if [[ -f "${SPEC}" ]]; then
    FOUND=$((FOUND + 1))
    echo ""
    echo ">>> Building Station ${n} from ${SPEC} ..."
    python3 "${RENDERER}" "${SPEC}"
  else
    echo ">>> [Skip] Spec not found: ${SPEC}"
  fi
done

if [[ "${FOUND}" -eq 0 ]]; then
  echo "Error: No station spec JSON files found in ${SPECS_DIR}" >&2
  exit 1
fi

echo ""
echo "============================================================"
echo "  All ${FOUND} station video(s) rebuilt successfully!"
echo "  Outputs: ${PROJECT_ROOT}/assets/videos/station{1..4}_preview.mp4"
echo "============================================================"
