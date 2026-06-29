# Selenium Automation Testing

This directory contains regression tests for the Flight Search Engine implemented in Python with Selenium WebDriver.

## Setup & Prerequisites

1. Ensure the Laravel local development server is running on `http://127.0.0.1:8000`:
   ```bash
   php artisan serve
   ```
2. Install Python dependencies:
   ```bash
   pip install -r selenium/requirements.txt
   ```

## Running the Tests

To run the regression tests:
```bash
python -m unittest selenium.test_regression
```

