#!/usr/bin/env bash
# Starts the cafe tutorial. Run from the project folder:  bash start.sh
# Then open http://localhost:8000  (Codespaces shows a pop-up or a Ports tab link)
cd "$(dirname "$0")" || exit 1
echo "Starting on http://localhost:8000  (press Ctrl+C to stop)"
php -S localhost:8000 -t public
