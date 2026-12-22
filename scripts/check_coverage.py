import sys
import xml.etree.ElementTree as ET

REPORT = "build/coverage/clover.xml"
MINIMUM_COVERAGE = 60

try:
    tree = ET.parse(REPORT)
    metrics = tree.getroot().find(".//project/metrics")

    if metrics is None:
        raise ValueError("Coverage metrics not found.")

    total = int(metrics.get("statements", 0))
    covered = int(metrics.get("coveredstatements", 0))

    if total == 0:
        raise ValueError("No statements found.")

    coverage = (covered / total) * 100

    print(f"Code coverage: {coverage:.2f}%")
    print(f"Minimum required: {MINIMUM_COVERAGE}%")

    if coverage < MINIMUM_COVERAGE:
        print("Quality gate failed.")
        sys.exit(1)

    print("Quality gate passed.")

except Exception as error:
    print(f"Coverage check failed: {error}")
    sys.exit(1)