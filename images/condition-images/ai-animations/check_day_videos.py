"""
Check the current folder for each WeatherAPI condition's daytime .mp4 file.

Expected file name format (all lower-case, spaces -> hyphens):
    "Moderate or heavy rain shower"  ->  moderate-or-heavy-rain-shower-day.mp4

Usage (run from the folder that holds the videos and weather_conditions.json):
    python check_day_videos.py
"""

import json
import os

JSON_FILE = "weather_conditions.json"


def day_filename(condition_text):
    """Turn a condition's 'day' text into its expected mp4 file name."""
    return condition_text.strip().lower().replace(" ", "-") + "-day.mp4"


def main():
    folder = os.getcwd()

    with open(os.path.join(folder, JSON_FILE), "r", encoding="utf-8") as f:
        conditions = json.load(f)

    # Exact (case-sensitive) names of the files actually in this folder
    files_here = set(os.listdir(folder))

    found = []
    missing = []

    for condition in conditions:
        filename = day_filename(condition["day"])
        if filename in files_here:
            found.append((condition["code"], filename))
        else:
            missing.append((condition["code"], filename))

    print(f"Checking: {folder}\n")

    print(f"FOUND ({len(found)}):")
    for code, filename in found:
        print(f"  [{code}] {filename}")

    print(f"\nMISSING ({len(missing)}):")
    for code, filename in missing:
        print(f"  [{code}] {filename}")

    print(f"\nTotal: {len(found)} of {len(conditions)} daytime videos present.")


if __name__ == "__main__":
    main()
