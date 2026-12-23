# TypedArray performance

The 2.0 development build took **34.5% less time to write 100 existing objects by index** than 1.5.0 in warm PHP with OPcache enabled. It also took **42.7% less time to add 100 integers with `[]`**. Both operations were faster in all 18 paired runs.

If you already have the values in a PHP array, pass them to the constructor. In 2.0, building an `IntegerArray` from 100 integers took **0.729 µs** in warm code, compared with **4.963 µs** for 100 individual writes with `[]`. The 1.5.0 constructor still handled that batch faster at **0.484 µs**.

These measurements cover local collection operations on PHP 8.4.28. They exclude HTTP, DTO hydration and application code. See [how the measurements were taken](#method).

## Time per operation

All times are medians in **microseconds (µs)** for the entire row. Cold measures the first use in a fresh request, including autoloading. Warm measures repeated use with the classes already loaded. A dash means the case was unavailable in that version.

### With OPcache

| Operation | Cold 1.0.2 | Cold 1.5.0 | Cold 2.0 | Warm 1.0.2 | Warm 1.5.0 | Warm 2.0 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Empty constructor | 12.973 | 20.441 | 9.232 | 0.106 | 0.188 | 0.092 |
| Construct from 1 integer | 12.690 | 21.947 | 11.393 | 0.151 | 0.198 | 0.128 |
| Construct from 100 integers | 18.310 | 24.481 | 12.147 | 2.817 | 0.484 | 0.729 |
| Construct from 1,000 integers | 40.475 | 26.048 | 19.296 | 26.750 | 2.731 | 5.957 |
| Construct from 100,000 integers | 3,231.683 | 702.415 | 1,086.082 | 3,109.419 | 705.596 | 1,019.458 |
| Construct from 100 integers with string keys | 17.046 | 23.622 | 11.507 | 2.928 | 0.582 | 0.844 |
| Construct from 100 existing objects | 18.998 | 24.637 | 12.543 | 3.497 | 0.889 | 1.063 |
| Construct from 50 integers and 50 strings | — | 30.447 | 13.999 | — | 0.854 | 0.797 |
| Write 100 integers with `[]` | 21.997 | 39.626 | 18.569 | 6.570 | 8.677 | 4.963 |
| Write 100 integers by index | 23.383 | 39.053 | 18.564 | 7.031 | 9.315 | 5.466 |
| Call `append()` 100 times | 28.371 | 35.235 | 21.325 | 10.559 | 7.900 | 5.824 |
| Write 100 existing objects by index | 25.392 | 40.604 | 21.059 | 8.402 | 8.752 | 5.663 |
| Sum 100 integers with `foreach` | 20.770 | 30.717 | 17.371 | 1.256 | 1.255 | 1.263 |
| Encode 100 integers with sequential keys | 16.916 | 27.200 | 14.584 | 0.818 | 0.814 | 0.820 |
| Encode 100 integers with sparse keys | 23.567 | 31.979 | 15.421 | 1.552 | 1.544 | 1.548 |

### Without OPcache

| Operation | Cold 1.0.2 | Cold 1.5.0 | Cold 2.0 | Warm 1.0.2 | Warm 1.5.0 | Warm 2.0 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Empty constructor | 78.041 | 243.617 | 51.222 | 0.120 | 0.223 | 0.096 |
| Construct from 1 integer | 72.580 | 239.271 | 51.211 | 0.177 | 0.234 | 0.131 |
| Construct from 100 integers | 78.567 | 239.557 | 52.759 | 3.604 | 0.731 | 0.728 |
| Construct from 1,000 integers | 114.041 | 247.682 | 57.508 | 34.621 | 5.004 | 5.964 |
| Construct from 100,000 integers | 4,040.180 | 1,340.159 | 1,096.982 | 3,893.511 | 920.229 | 1,025.950 |
| Construct from 100 integers with string keys | 78.996 | 240.885 | 55.898 | 3.747 | 0.817 | 0.866 |
| Construct from 100 existing objects | 83.774 | 247.082 | 53.891 | 4.704 | 1.051 | 0.975 |
| Construct from 50 integers and 50 strings | — | 254.517 | 56.997 | — | 1.154 | 0.855 |
| Write 100 integers with `[]` | 81.915 | 257.231 | 59.213 | 8.450 | 9.589 | 4.817 |
| Write 100 integers by index | 87.505 | 253.205 | 62.058 | 9.117 | 9.903 | 5.510 |
| Call `append()` 100 times | 90.358 | 265.356 | 63.344 | 13.862 | 8.688 | 5.760 |
| Write 100 existing objects by index | 92.653 | 257.458 | 61.918 | 10.485 | 9.519 | 5.621 |
| Sum 100 integers with `foreach` | 82.927 | 248.558 | 56.273 | 1.264 | 1.274 | 1.254 |
| Encode 100 integers with sequential keys | 83.680 | 238.360 | 56.843 | 0.830 | 0.818 | 0.823 |
| Encode 100 integers with sparse keys | 87.498 | 245.668 | 60.158 | 1.512 | 1.513 | 1.515 |

## Peak memory

For a batch of 100 integers, most of the memory savings came on first use with OPcache disabled. Once the classes were loaded, the difference between 2.0 and 1.5.0 was **64 bytes** for both 100 and 100,000 integers.

| Constructor | OPcache | 1.0.2 | 1.5.0 | 2.0 |
| --- | --- | ---: | ---: | ---: |
| Cold, 100 integers | Off | 67,184 B | 180,656 B | 48,264 B |
| Cold, 100 integers | On | 4,072 B | 5,120 B | 4,040 B |
| Warm, 100 integers | On | 2,864 B | 2,896 B | 2,832 B |
| Warm, 100,000 integers | On | 2,101,576 B | 2,101,608 B | 2,101,544 B |

<details>
<summary>Peak PHP memory by operation with OPcache (bytes)</summary>

| Operation | Cold 1.0.2 | Cold 1.5.0 | Cold 2.0 | Warm 1.0.2 | Warm 1.5.0 | Warm 2.0 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Empty constructor | 1,880 | 2,560 | 1,880 | 304 | 336 | 272 |
| Construct from 1 integer | 1,880 | 2,720 | 1,880 | 464 | 496 | 432 |
| Construct from 100 integers | 4,072 | 5,120 | 4,040 | 2,864 | 2,896 | 2,832 |
| Construct from 1,000 integers | 21,992 | 23,040 | 21,960 | 20,784 | 20,816 | 20,752 |
| Construct from 100,000 integers | 2,102,784 | 2,103,832 | 2,102,752 | 2,101,576 | 2,101,608 | 2,101,544 |
| Construct from 100 integers with string keys | 9,704 | 10,752 | 9,672 | 8,496 | 8,528 | 8,464 |
| Construct from 100 existing objects | 4,072 | 5,120 | 4,040 | 2,864 | 2,896 | 2,832 |
| Construct from 50 integers and 50 strings | — | 5,120 | 4,040 | — | 2,896 | 2,832 |
| Write 100 integers with `[]` | 4,016 | 5,656 | 3,984 | 2,808 | 2,840 | 2,776 |
| Write 100 integers by index | 4,016 | 5,656 | 3,984 | 2,808 | 2,840 | 2,776 |
| Call `append()` 100 times | 4,016 | 5,656 | 3,984 | 2,808 | 2,840 | 2,776 |
| Write 100 existing objects by index | 4,016 | 5,656 | 3,984 | 2,808 | 2,840 | 2,776 |
| Sum 100 integers with `foreach` | 4,272 | 5,320 | 4,240 | 256 | 256 | 256 |
| Encode 100 integers with sequential keys | 10,768 | 11,816 | 10,736 | 6,752 | 6,752 | 6,752 |
| Encode 100 integers with sparse keys | 26,184 | 27,232 | 26,152 | 16,536 | 16,536 | 16,536 |

</details>

<details>
<summary>Peak PHP memory by operation without OPcache (bytes)</summary>

| Operation | Cold 1.0.2 | Cold 1.5.0 | Cold 2.0 | Warm 1.0.2 | Warm 1.5.0 | Warm 2.0 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Empty constructor | 67,184 | 180,656 | 48,264 | 304 | 336 | 272 |
| Construct from 1 integer | 67,184 | 180,656 | 48,264 | 464 | 496 | 432 |
| Construct from 100 integers | 67,184 | 180,656 | 48,264 | 2,864 | 2,896 | 2,832 |
| Construct from 1,000 integers | 67,184 | 180,656 | 48,264 | 20,784 | 20,816 | 20,752 |
| Construct from 100,000 integers | 2,121,912 | 2,178,552 | 2,110,544 | 2,101,576 | 2,101,608 | 2,101,544 |
| Construct from 100 integers with string keys | 67,184 | 180,656 | 48,264 | 8,496 | 8,528 | 8,464 |
| Construct from 100 existing objects | 67,120 | 180,536 | 48,176 | 2,864 | 2,896 | 2,832 |
| Construct from 50 integers and 50 strings | — | 180,592 | 48,232 | — | 2,896 | 2,832 |
| Write 100 integers with `[]` | 67,184 | 180,656 | 48,264 | 2,808 | 2,840 | 2,776 |
| Write 100 integers by index | 67,184 | 180,656 | 48,264 | 2,808 | 2,840 | 2,776 |
| Call `append()` 100 times | 67,184 | 180,656 | 48,264 | 2,808 | 2,840 | 2,776 |
| Write 100 existing objects by index | 67,120 | 180,536 | 48,176 | 2,808 | 2,840 | 2,776 |
| Sum 100 integers with `foreach` | 67,184 | 180,656 | 48,264 | 256 | 256 | 256 |
| Encode 100 integers with sequential keys | 67,184 | 180,656 | 48,264 | 6,752 | 6,752 | 6,752 |
| Encode 100 integers with sparse keys | 67,184 | 180,656 | 48,264 | 16,536 | 16,536 | 16,536 |

</details>

## JSON lists and objects

Choose the [JSON shape](../README.md#choose-the-json-shape) your API expects. `TypedArray` follows PHP's array encoding. `TypedCollection` always emits a list and `TypedMap` always emits an object. All three retain the original keys in PHP.

A separate run measured warm `json_encode()` calls in 2.0 with OPcache enabled. Times are in **µs**.

| Input | `TypedArray` | `TypedCollection` | `TypedMap` |
| --- | ---: | ---: | ---: |
| Empty | 0.086 | 0.099 | 0.104 |
| 100 integers, keys 0 through 99 | 0.821 | 0.847 | 2.298 |
| 100 integers, keys 2, 4, …, 200 | 1.524 | 1.094 | 2.521 |

For sparse keys, only `TypedCollection` produces a list. Its JSON omits the keys, so the three timings cover different output shapes.

## Method

The 23 December 2026 run compared 1.0.2 (`7240c31`), 1.5.0 (`60aae1d`) and the 2.0 development snapshot (`67819b9`). The results describe this build and environment. Actual timings depend on PHP, hardware and workload.

- **Environment.** PHP 8.4.28 CLI server in Docker on Linux with JIT disabled. Separate server processes ran with OPcache on and off. The measurement driver and the PHP server used separate logical CPUs.
- **Timing.** Each scenario ran in 18 blocks with shuffled scenario order. For three-way comparisons, each possible version order ran three times. Times come from `hrtime(true)`. The percentages above are medians of the changes within each paired block, so they can differ from ratios of column medians.
- **Cold.** Each request started with the collection classes unloaded. Timing included collection construction and the indicated operation. With OPcache enabled, compiled code could already be shared. Process startup, HTTP overhead, input preparation and creation of the objects being inserted were outside the timer.
- **Warm.** Each block measured a batch of repetitions and divided elapsed time by the repetition count. The tables report the median of those block averages. Constructors and writes used a fresh collection per repetition. Reads and JSON encoding reused a populated collection.
- **Memory.** Peak bytes are the increase over PHP memory in use immediately before one operation, measured with `memory_reset_peak_usage()` and `memory_get_peak_usage(false)`. The figures exclude prepared inputs, shared OPcache memory and other process memory.
- **Checks.** The harness verified the loaded source, OPcache state, stored values and keys, sums and JSON output. It also checked that an invalid write raised `TypeError` and left the collection empty.

[Back to the README](../README.md)
