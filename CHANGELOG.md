# Changelog

## 1.7.2 — 2026-12-24

- Create the persistent external WirePlumber state volume automatically during PipeWire startup and updates.
- Route the PipeWire update procedure through the shared startup helper, preserving orphan-container cleanup.
- Separate fast installation/update-script validation from the full audio integration matrix.
- Retain the complete AMD64 and ARM64 integration tests for changes to PipeWire, MPD, Compose and audio images.
