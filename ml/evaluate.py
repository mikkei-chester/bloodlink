"""
Tests a machine-learning forecast of monthly blood demand against the simple methods BloodLink uses.

Input: a CSV of bags requested per blood type per month (month, blood_type, bags[, demo_bags, source]),
either data/synthetic_demand.csv (made up, see synthetic.py) or data/bloodlink_demand.csv from
`php artisan bloodlink:export-demand` (totals only, no personal data).

Method (rolling origin, the same idea as the accuracy line on the demand chart): for each of the last
--test-months complete months, every method may use only the months before it, predicts that month
for every blood type, and is compared with what was actually asked for. Methods:

- model:          HistGradientBoostingRegressor (Poisson loss) on the last 1, 2, 3 and 12 months, the
                  3-month average, the calendar month and the blood type. Retrained for every test month
                  on earlier months only. Settings are fixed in advance and not tuned on the test months.
- average_3:      average of the last 3 months (BloodLink's forecast, App\\Support\\DemandForecast).
- last_month:     same as the month before.
- same_month_ly:  same month last year.

Errors are mean absolute error in bags: per blood type and month, and for the monthly total across
types (the figure the demand chart shows). Results are advisory research output: nothing here is read
by the app, and no forecast is ever used to rank, delay or refuse a blood request.

Run: .venv/Scripts/python evaluate.py data/synthetic_demand.csv
     .venv/Scripts/python evaluate.py data/bloodlink_demand.csv --exclude-demo
"""

import argparse
import csv
import json
import math
from collections import defaultdict
from datetime import date
from pathlib import Path

import numpy as np
from sklearn.ensemble import HistGradientBoostingRegressor

TYPES = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"]
LAGS = (1, 2, 3, 12)
MODEL_SETTINGS = dict(loss="poisson", max_iter=200, learning_rate=0.05, min_samples_leaf=10, random_state=0)


def load(path: Path, exclude_demo: bool):
    series: dict[str, dict[str, float]] = defaultdict(dict)
    sources = set()
    demo, total = 0.0, 0.0
    with path.open(encoding="utf-8") as f:
        for row in csv.DictReader(f):
            bags = float(row["bags"])
            demo_bags = float(row.get("demo_bags") or 0)
            demo += demo_bags
            total += bags
            sources.add(row.get("source") or "BloodLink export")
            series[row["blood_type"]][row["month"]] = bags - demo_bags if exclude_demo else bags
    months = sorted({m for s in series.values() for m in s})
    matrix = np.array([[series.get(t, {}).get(m, 0.0) for m in months] for t in TYPES])
    return months, matrix, sorted(sources), demo, total


def features(matrix: np.ndarray, months: list[str], t: int, k: int) -> list[float]:
    month_of_year = int(months[t][5:7])
    past = matrix[k]
    row = [past[t - lag] for lag in LAGS]
    row.append(past[t - 3:t].mean())
    row += [math.sin(2 * math.pi * month_of_year / 12), math.cos(2 * math.pi * month_of_year / 12)]
    row += [1.0 if i == k else 0.0 for i in range(len(TYPES))]
    return row


def evaluate(months, matrix, test_months: int):
    first_usable = max(LAGS)  # the first month with a full year before it
    n = len(months)
    tests = list(range(max(first_usable + 1, n - test_months), n))
    if len(tests) < 3:
        return None

    predictions = {name: [] for name in ("model", "average_3", "last_month", "same_month_ly")}
    actual = []
    for t in tests:
        X = [features(matrix, months, s, k) for s in range(first_usable, t) for k in range(len(TYPES))]
        y = [matrix[k][s] for s in range(first_usable, t) for k in range(len(TYPES))]
        if sum(y) == 0:
            # Nothing asked for in any earlier month: a Poisson model cannot be fitted, and zero is its answer.
            predictions["model"].append(np.zeros(len(TYPES)))
        else:
            model = HistGradientBoostingRegressor(**MODEL_SETTINGS).fit(np.array(X), np.array(y))
            predictions["model"].append(model.predict(np.array([features(matrix, months, t, k) for k in range(len(TYPES))])))
        predictions["average_3"].append(matrix[:, t - 3:t].mean(axis=1))
        predictions["last_month"].append(matrix[:, t - 1])
        predictions["same_month_ly"].append(matrix[:, t - 12])
        actual.append(matrix[:, t])

    actual = np.array(actual)  # test months x types
    result = {"test_months": [months[t] for t in tests], "methods": {}}
    for name, pred in predictions.items():
        pred = np.array(pred)
        result["methods"][name] = {
            "mae_per_type_month": round(float(np.abs(pred - actual).mean()), 2),
            "mae_monthly_total": round(float(np.abs(pred.sum(axis=1) - actual.sum(axis=1)).mean()), 2),
            "mae_by_type": {TYPES[k]: round(float(np.abs(pred[:, k] - actual[:, k]).mean()), 2) for k in range(len(TYPES))},
        }
    return result


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    parser.add_argument("csv", type=Path)
    parser.add_argument("--test-months", type=int, default=24)
    parser.add_argument("--exclude-demo", action="store_true", help="leave out bags from BloodLink's demo seeders")
    args = parser.parse_args()

    months, matrix, sources, demo, total = load(args.csv, args.exclude_demo)
    print(f"Data: {args.csv} ({len(months)} months). Source: {', '.join(sources)}")
    if total and demo / total > 0.5 and not args.exclude_demo:
        print("WARNING: most of this data is demo or synthetic. These results say nothing about real demand.")

    if matrix.sum() == 0:
        print("No demand left to test on" + (" once demo data is excluded." if args.exclude_demo else "."))
        return

    result = evaluate(months, matrix, args.test_months)
    if result is None:
        print(f"Not enough data: the test needs at least {max(LAGS) + 4} complete months ({len(months)} here).")
        return

    print(f"Tested on {len(result['test_months'])} months, {result['test_months'][0]} to {result['test_months'][-1]}.\n")
    print("| Method | MAE per type and month (bags) | MAE of the monthly total (bags) |")
    print("|---|---|---|")
    for name, m in result["methods"].items():
        print(f"| {name} | {m['mae_per_type_month']} | {m['mae_monthly_total']} |")

    out = Path(__file__).parent / "results" / f"{args.csv.stem}.json"
    out.parent.mkdir(exist_ok=True)
    out.write_text(json.dumps({
        "data": str(args.csv), "sources": sources, "exclude_demo": args.exclude_demo,
        "demo_share": round(demo / total, 3) if total else None, "run_on": date.today().isoformat(),
        "model": "HistGradientBoostingRegressor", "model_settings": MODEL_SETTINGS, "lags": LAGS,
        **result,
    }, indent=2), encoding="utf-8")
    print(f"\nSaved {out}")


if __name__ == "__main__":
    main()
