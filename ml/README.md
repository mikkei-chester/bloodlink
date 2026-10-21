# ml/: optional forecasting experiment

This folder tests whether a machine-learning model forecasts monthly blood demand better than the simple average BloodLink uses. It is **research only**: the app never reads anything from it, and no forecast is ever used to rank, delay or refuse a blood request. The findings are in [RESULTS.md](RESULTS.md). In short, the model did not reliably beat the 3-month average.

## Data and privacy

- `data/synthetic_demand.csv` is **SYNTHETIC: not real Philippine demand.** It is made by `synthetic.py`, every row is labelled in its `source` column, and its parameters are arbitrary.
- `data/bloodlink_demand.csv` comes from `php artisan bloodlink:export-demand`, run from the project root. It holds totals only: month, blood type, bags requested, and bags from the demo seeders. There are no names, contacts or request ids. It is kept out of git (`.gitignore`), and each export writes an audit entry.

## Setup (Windows)

From this folder:

    python -m venv .venv
    .venv\Scripts\python -m pip install -r requirements.txt

Tested with Python 3.14.0.

## Run

    .venv\Scripts\python synthetic.py
    .venv\Scripts\python evaluate.py data\synthetic_demand.csv

    cd ..
    php artisan bloodlink:export-demand
    cd ml
    .venv\Scripts\python evaluate.py data\bloodlink_demand.csv --exclude-demo

`evaluate.py` prints a table and saves `results/<data name>.json`. It warns when most of the data is demo or synthetic. It stops with "not enough data" below 16 complete months.
