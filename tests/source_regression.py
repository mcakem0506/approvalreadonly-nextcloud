#!/usr/bin/env python3
"""Source-level regression guardrails, not a substitute for runtime or security tests.

Deliberately checks narrow invariants in the published beta. Nextcloud integration
and concurrent writes still require the release-gate tests in docs/RELEASE_GATE_RU.md.
"""
from pathlib import Path

root = Path(__file__).resolve().parents[1]
service = (root / "lib/Service/FreezeService.php").read_text(encoding="utf-8")
listener = (root / "lib/Listener/RegisterReadOnlyFlowListener.php").read_text(encoding="utf-8")
controller = (root / "lib/Controller/FreezeController.php").read_text(encoding="utf-8")
migration = (root / "lib/Migration/Version020000Date20261203000000.php").read_text(encoding="utf-8")

checks = {
    "requires nonempty fixation reason": "if ($reason === '')" in service,
    "enforces reason length on server": "mb_strlen($reason)>1000" in service,
    "unlock tied to caller UID": "$row['locker_uid']!==$uid" in service,
    "lock requires update permission": "Constants::PERMISSION_UPDATE" in service,
    "guard checked before lock/unlock mutations": service.count("$this->ready();") >= 2,
    "freeze tag is restricted": "$tag->isUserAssignable()" in service and "$tag->isUserVisible()" in service,
    "protected file keeps share permission": "Constants::PERMISSION_READ | Constants::PERMISSION_SHARE" in listener,
    "guard explicitly enabled": "getAppValue('approvalreadonly','freeze_guard','off') !== 'on'" in listener,
    "file ID unique in DB": "approvalreadonly_file_unique" in migration,
    "history records user ID": "'actor_uid'" in migration,
    "lock endpoint is POST": "'verb'=>'POST'" in (root / "appinfo/routes.php").read_text(encoding="utf-8"),
    "OCS controller does not disable CSRF on writes": "NoCSRFRequired" not in controller,
}
failed = [name for name, passed in checks.items() if not passed]
for name, passed in checks.items():
    print(("PASS" if passed else "FAIL") + " " + name)
if failed:
    raise SystemExit(f"{len(failed)} source-level regressions")
print("\nNOTE: Source checks passed; runtime authorization, races, backups and WebDAV remain unverified.")
