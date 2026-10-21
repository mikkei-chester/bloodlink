"""
SYNTHETIC DATA. NOT REAL PHILIPPINE BLOOD DEMAND.

Writes data/synthetic_demand.csv: made-up bags requested per blood type per month, so the forecasting
experiment has a series long enough to test on. Every number below is an arbitrary choice made for
testing, not a measurement or a published figure:

- base: average bags per month for each type. The order (O+ most, AB- least) follows the made-up
  demo seeder in database/seeders/DemandHistoryDemoSeeder.php; the sizes are invented.
- trend: +1% a month.
- season: +/-20% over the year, highest in BASE_PEAK_MONTH. There is no source for a Philippine
  seasonal pattern; it is put in on purpose so we can see whether a model finds a pattern that is there.
- noise: Poisson counts around that average.

Because the seasonal pattern is built in, a model that learns seasons will look good on this data.
That shows the pipeline works, not that it would beat the simple average on real demand.

Run: .venv/Scripts/python synthetic.py
"""

import csv
import math
from pathlib import Path

import numpy as np

SEED = 20261022
START_YEAR, MONTHS = 2021, 60  # Jan 2021 to Dec 2025
BASE = {"O+": 12.0, "A+": 7.0, "B+": 7.0, "AB+": 2.0, "O-": 1.5, "A-": 1.0, "B-": 1.0, "AB-": 0.5}
TREND_PER_MONTH = 0.01
SEASON_AMPLITUDE = 0.20
BASE_PEAK_MONTH = 6  # June; arbitrary
LABEL = "SYNTHETIC - not real Philippine demand"

OUT = Path(__file__).parent / "data" / "synthetic_demand.csv"


def main() -> None:
    rng = np.random.default_rng(SEED)
    OUT.parent.mkdir(parents=True, exist_ok=True)

    with OUT.open("w", newline="", encoding="utf-8") as f:
        writer = csv.writer(f)
        writer.writerow(["month", "blood_type", "bags", "demo_bags", "source"])
        for i in range(MONTHS):
            year, month = START_YEAR + i // 12, i % 12 + 1
            season = 1 + SEASON_AMPLITUDE * math.cos(2 * math.pi * (month - BASE_PEAK_MONTH) / 12)
            trend = (1 + TREND_PER_MONTH) ** i
            for blood_type, base in BASE.items():
                bags = int(rng.poisson(base * season * trend))
                # Every row is made up, so all of it counts as demo data.
                writer.writerow([f"{year}-{month:02d}", blood_type, bags, bags, LABEL])

    print(f"Wrote {MONTHS} months x {len(BASE)} blood types of SYNTHETIC demand to {OUT}")


if __name__ == "__main__":
    main()
