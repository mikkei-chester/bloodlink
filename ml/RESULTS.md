# Forecast experiment: results

**All results below are on SYNTHETIC data. They are not real Philippine blood demand and must not be presented as such.**

Run on 2026-10-22 with `evaluate.py` (Python 3.14.0, numpy 2.5.4, scikit-learn 1.9.1).

## Question

Does a machine-learning model forecast next month's bags requested per blood type better than the average of the last three months, which BloodLink uses today (`App\Support\DemandForecast`)?

## Data

`data/synthetic_demand.csv`, made by `synthetic.py` (seed 20261022): 60 months (Jan 2021 to Dec 2025) × 8 blood types. It has Poisson noise around a made-up average with a +1% monthly trend and a ±20% seasonal swing. The seasonal swing was put in on purpose, so a model that can learn seasons has something to find. Every parameter is arbitrary (see the top of `synthetic.py`).

No real data was tested. The test needs at least 16 complete months of requests, and the export was not run against the development database for this write-up.

## Method

This is a rolling-origin test over the last 24 months (Jan 2024 to Dec 2025). For each test month, every method may use only earlier months. The model (HistGradientBoostingRegressor with Poisson loss) is retrained each month and uses these inputs:
- the last 1, 2, 3 and 12 months;
- the 3-month average;
- the calendar month;
- the blood type.

Its settings were fixed before the run and not tuned. The error is the mean absolute error in bags.

## Result (seed 20261022)

| Method | MAE per type and month (bags) | MAE of the monthly total (bags) |
|---|---|---|
| ML model | 2.15 | 8.18 |
| Average of last 3 months (current app) | 2.11 | 9.00 |
| Same as last month | 2.54 | 9.71 |
| Same month last year | 2.52 | 9.38 |

## Robustness check: five more synthetic seeds

| Seed | Model (type / total) | Average of 3 (type / total) | Last month (type / total) | Same month last year (type / total) |
|---|---|---|---|---|
| 1 | 2.09 / 8.22 | 2.08 / 8.08 | 2.31 / 8.04 | 2.39 / 8.67 |
| 2 | 2.16 / 7.67 | 2.29 / 8.14 | 2.71 / 7.46 | 2.49 / 6.46 |
| 3 | 2.44 / 10.15 | 2.48 / 10.49 | 2.84 / 10.92 | 2.56 / 8.67 |
| 4 | 2.31 / 11.22 | 1.98 / 9.35 | 2.42 / 10.50 | 2.45 / 10.71 |
| 5 | 1.95 / 7.14 | 1.95 / 7.03 | 2.27 / 6.33 | 2.05 / 6.75 |

## Conclusion

- **The model does not reliably beat the 3-month average.** Across six synthetic datasets it wins on the monthly total in 3 and loses in 3, and per blood type the two are within about 0.3 bags of each other. This holds even though a seasonal pattern was deliberately built in. With 5 years of noisy monthly counts, there is not enough signal for the model to pull ahead.
- **No method wins every time.** On some seeds, "same month last year" or "same as last month" is best for the total.
- **Recommendation:** keep the 3-month average as BloodLink's forecast. The ML model stays an optional research tool and is not wired into the app. Re-run this test on real data once BloodLink has at least two years of real requests (`php artisan bloodlink:export-demand`, then `evaluate.py --exclude-demo`). Only consider showing a model estimate if it beats the average there, and then only as an advisory figure next to it.

## Limits

- Synthetic data only. Its pattern is our own assumption, so these numbers say nothing about real demand.
- 24 test months per run, with no significance test. The differences above are small enough to be noise.
- One model family with untuned settings. A tuned model might do better, but tuning on the same test months would overstate it.
- The test counts bags requested (as the demand chart does), not bags issued.
