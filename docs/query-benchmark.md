# RAMZA list and analytics benchmark

Run `php scripts/benchmark-lists.php` on a local MariaDB database after migrations. The script uses MariaDB sequence tables and session-local temporary copies of the table structures. No account rows are copied. Reserve disk space and run outside busy periods, as temporary tables still use database resources.

## Measurement

MariaDB 10.4.32, one connection, 100,000 synthetic rows per table across eight tables. Each SELECT was measured with PHP hrtime including result fetch, using the median of nine executions after one warmup. The script checks returned rows for equality. Timings exclude Laravel rendering, pagination counts, additional relations, network traffic to third parties and concurrent traffic. The subscription sample compares aggregate plan matches across 10,000 users with ten subscription records each. Dwell and visibility use simplified aggregates for the corresponding filters.

| Query | Before (ms) | After (ms) |
|---|---:|---:|
| Board, 15 jobs | 198.109 | 0.742 |
| Admin, 12 jobs | 292.683 | 0.673 |
| Ten candidates from a popular job | 385.416 | 0.513 |
| Unresolved tickets | 152.935 | 0.731 |
| Recent applications | 211.698 | 0.655 |
| Pending applications | 312.918 | 0.406 |
| Talent to active subscription join | 1614.906 | 100.516 |
| Freelancer dwell | 266.083 | 0.350 |
| Profile visibility | 214.230 | 1.013 |
| Chat control | 0.282 | 0.683 |
| Project grouped count control | 23.853 | 24.731 |

## Interpretation

The two controls received no new indexes. The dashboard reuses the status totals to avoid an additional count. The talent join continues to evaluate all candidates, with at most one active subscription lookup per user. Ranking still involves a computed score. Newest-first lists now use descending IDs for timestamp ties, matching the admin board. Timestamps in the sample are unique. The ticket scan depends on how many recent tickets are resolved. Profile path matching retains the full equality predicate after narrowing by the first 48 characters.

An additional alternating insert test on empty temporary tables with nine measured batches per variant took 22.215 ms before and 35.517 ms after per 1,000 analytics events. Recheck this write cost and tail latency under production-like concurrent traffic. These local numbers cannot predict production capacity.

## References

Markus Winand discusses ordering and indexing in [Sorting and Grouping](https://use-the-index-luke.com/sql/sorting-grouping). MariaDB describes the [composite index design process](https://mariadb.com/docs/server/ha-and-performance/optimization-and-tuning/optimization-and-indexes/building-the-best-index-for-a-given-select). Laravel covers pagination trade-offs in [Database Pagination](https://laravel.com/docs/12.x/pagination).
