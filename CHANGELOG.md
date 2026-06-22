# Changelog

All notable changes to this package are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-05-15

First public release. Frozen showcase version.

### Added

- **Core value objects.** `TimeSlot` (immutable `[start, start+duration)` window with optional
  tags/payload), `SlotBag` (ordered, non-overlapping collection with O(log n) lookup) and
  `MergedSlotBag` (auto-merges adjacent/overlapping slots on insert).
- **Operations.** `SlotProcessor::invertSlotBags()` and `SlotProcessor::mergeSlotBags()` for
  computing availability and combining busy periods.
- **Placement algorithms.** `FirstFitAlgorithm` and `BestFitAlgorithm` with `AlignmentOption`
  (LEFT / RIGHT / MIDDLE / NONE), behind an `AlgorithmFactory`.
- **`TimeSlot::pad()` / `AbstractSlotBag::pad()`** — immutable widening of slots, with clamping
  to non-negative bounds; padded slots that overlap/touch merge automatically in `MergedSlotBag`.
- **`SlotTools::discretize()`** — emits candidate slots `start + N*step` while they fit inside a
  free window; useful for proposing appointment slots.
- **`Schedule\WeeklySchedule`** — immutable value object for recurring weekly schedules
  (ISO 1=Mon … 7=Sun), with `fromArray()`, `fromDsl()`, `forDate()`, `forRange()`.
- **`TimeRanges` DSL** — `TimeRanges`, `TimeRangesParser`, `TimeRangesGenerator`. Laravel-free:
  the facade requires an explicit window (no implicit `now()` fallback).
- **Optional Laravel integration** — service provider + facade under `src/Laravel/`.

### Tests

- 147 tests / 658 assertions green (PHPUnit), plus a PHPBench suite for the hot paths.

[1.0.0]: https://github.com/mdps/slot-engine/releases/tag/v1.0.0
