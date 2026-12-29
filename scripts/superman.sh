#!/bin/bash

# Script to collect Super preferences and cache data
# Compatible with super 5.x (/Library/Management/super) and 6.x
# (/Library/Application Support/super + /Library/Preferences).
# Author: Ofir
# Version: 18

# --- Configuration ---
SCRIPT_DIR=$(dirname "$0")
CACHE_DIR="${SCRIPT_DIR}/cache"
OUTPUT_FILE="${CACHE_DIR}/superman.txt"
SEPARATOR=' = '
MANAGED_PREFS_FILE="/Library/Managed Preferences/com.macjutsu.super.plist"
LAUNCH_DAEMON_LABEL="com.macjutsu.super"
LAUNCH_DAEMON_PLIST="/Library/LaunchDaemons/${LAUNCH_DAEMON_LABEL}.plist"
SUPER_LINK="/usr/local/bin/super"

PREFS_FILE=""
LOG_FILE=""
SOFA_MACOS_CACHE=""
SUPER_INSTALLED="0"

# --- Helper Functions ---
create_cache_dir() {
    mkdir -p "${CACHE_DIR}" || {
        echo "Error: Failed to create cache directory" >&2
        exit 1
    }
}

# Resolve prefs/log/SOFA paths for super 5.x and 6.x layouts.
# See https://github.com/Macjutsu/super/releases (6.0.x file-structure reorganization).
resolve_super_paths() {
    local candidate

    for candidate in \
        "/Library/Preferences/com.macjutsu.super.plist" \
        "/Library/Application Support/super/com.macjutsu.super.plist" \
        "/Library/Management/super/com.macjutsu.super.plist"
    do
        if [[ -f "${candidate}" ]] && [[ -r "${candidate}" ]]; then
            PREFS_FILE="${candidate}"
            break
        fi
    done

    for candidate in \
        "/var/log/super.log" \
        "/Library/Application Support/super/logs/super.log" \
        "/Library/Management/super/logs/super.log"
    do
        if [[ -f "${candidate}" ]] && [[ -r "${candidate}" ]]; then
            LOG_FILE="${candidate}"
            break
        fi
    done

    for candidate in \
        "/Library/Application Support/super/caches/macos_data_feed.json" \
        "/Library/Management/super/caches/macos_data_feed.json"
    do
        if [[ -f "${candidate}" ]] && [[ -r "${candidate}" ]]; then
            SOFA_MACOS_CACHE="${candidate}"
            break
        fi
    done
}

# True when super has a recognizable install footprint (5.x or 6.x).
# Require real artifacts — not an empty leftover working directory.
super_is_installed() {
    local candidate

    if [[ -n "${PREFS_FILE}" ]]; then
        return 0
    fi
    if [[ -e "${SUPER_LINK}" ]]; then
        return 0
    fi
    if [[ -f "${LAUNCH_DAEMON_PLIST}" ]]; then
        return 0
    fi
    for candidate in \
        "/Library/Application Support/super/super" \
        "/Library/Management/super/super" \
        "/Library/Management/super/super-starter"
    do
        if [[ -e "${candidate}" ]]; then
            return 0
        fi
    done
    return 1
}

# Matches super --config-status: LaunchDaemon loaded in launchd.
super_launchdaemon_loaded() {
    launchctl print "system/${LAUNCH_DAEMON_LABEL}" 2>/dev/null \
        | grep -q "system/${LAUNCH_DAEMON_LABEL}"
}

# Truly on: installed and LaunchDaemon loaded, unless relaunch was explicitly
# disabled (NextAutoLaunch FALSE/false). Matches super-starter / config-status:
# a missing/empty NextAutoLaunch still arms the daemon (mid-run clear, crash
# before deferral write, restart-imminent). Only FALSE/false means Off.
super_is_enabled() {
    local next_auto_launch="${1:-}"

    if [[ "${SUPER_INSTALLED}" != "1" ]]; then
        return 1
    fi
    if [[ ! -f "${LAUNCH_DAEMON_PLIST}" ]]; then
        return 1
    fi
    if ! super_launchdaemon_loaded; then
        return 1
    fi
    if [[ "${next_auto_launch}" == "FALSE" ]] || [[ "${next_auto_launch}" == "false" ]]; then
        return 1
    fi
    return 0
}

# Read a key from a plist via defaults, with PlistBuddy fallback (defaults can
# fail with "Domain not found" even when the file is readable).
plist_read_key() {
    local plist="$1"
    local key="$2"
    local value=""

    [[ -z "${plist}" ]] && return 1
    [[ ! -f "${plist}" ]] && return 1
    [[ ! -r "${plist}" ]] && return 1

    value=$(defaults read "${plist}" "${key}" 2>/dev/null)
    if [[ $? -eq 0 ]]; then
        echo "${value}"
        return 0
    fi

    value=$(/usr/libexec/PlistBuddy -c "Print :${key}" "${plist}" 2>/dev/null)
    if [[ $? -eq 0 ]]; then
        echo "${value}"
        return 0
    fi
    return 1
}

prefs_value() {
    local key="$1"
    local managed_value=""

    if [[ -f "${MANAGED_PREFS_FILE}" ]] && [[ -r "${MANAGED_PREFS_FILE}" ]]; then
        managed_value=$(plist_read_key "${MANAGED_PREFS_FILE}" "${key}")
        if [[ $? -eq 0 ]]; then
            echo "${managed_value}"
            return 0
        fi
    fi

    if [[ -n "${PREFS_FILE}" ]]; then
        plist_read_key "${PREFS_FILE}" "${key}"
    fi
}

# Return the first non-empty prefs_value among the given keys (v5/v6 aliases).
prefs_value_any() {
    local key value
    for key in "$@"; do
        value=$(prefs_value "${key}")
        if [[ -n "${value}" ]]; then
            echo "${value}"
            return 0
        fi
    done
    return 1
}

# True for defaults/plist boolean-ish values (1/TRUE/true/YES/yes).
prefs_is_truthy() {
    case "${1}" in
        1|TRUE|True|true|YES|Yes|yes) return 0 ;;
        *) return 1 ;;
    esac
}

# Normalize a prefs value to 0/1; empty → default (second arg, default 0).
prefs_bool_01() {
    local raw="${1:-}"
    local default="${2:-0}"

    if [[ -z "${raw}" ]]; then
        echo "${default}"
        return 0
    fi
    if prefs_is_truthy "${raw}"; then
        echo "1"
    else
        echo "0"
    fi
}

write_output() {
    local key="$1"
    local value="$2"
    echo "${key}${SEPARATOR}${value}"
}

# Normalize super date strings (ISO and super's YYYY-MM-DD:hh:mm[:ss]).
# Fill omitted time fields with 00 — macOS date otherwise uses the current clock.
normalize_super_date() {
    local raw="$1"
    local out=""
    local fmt

    [[ -z "${raw}" ]] && return 0

    # Super uses YYYY-MM-DD:hh:mm[:ss] (colons throughout).
    if [[ "${raw}" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]]; then
        raw="${raw}:00:00:00"
    elif [[ "${raw}" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}:[0-9]{2}:[0-9]{2}$ ]]; then
        raw="${raw}:00"
    fi

    for fmt in "%Y-%m-%dT%H:%M:%S" "%Y-%m-%d:%H:%M:%S" "%Y-%m-%dT%H:%M:%SZ"; do
        out=$(date -j -f "${fmt}" "${raw}" "+%Y-%m-%d %H:%M:%S" 2>/dev/null) && {
            echo "${out}"
            return 0
        }
    done

    echo "${raw}"
}

# Effective soft/hard deadline date for the Soft/Hard Deadline columns.
# Super has three deadline families (count / days / absolute date). For dates:
# 1) absolute prefs DeadlineDateSoft|Hard
# 2) Super-computed DeadlineDaysSoftDate|HardDate (days after zero; written mid-workflow)
# 3) client-side zero date + DeadlineDaysSoft|Hard when both are present
# Count deadlines have no calendar date. SoftDate/HardDate are cleared when the
# workflow resets, so empty Soft/Hard Deadline after Complete is expected.
resolve_deadline_date() {
    local absolute_key="$1"
    local computed_key="$2"
    local days="${3:-}"
    local zero_date="${4:-}"
    local value=""
    local zero_day=""

    value=$(normalize_super_date "$(prefs_value "${absolute_key}")")
    if [[ -n "${value}" ]]; then
        echo "${value}"
        return 0
    fi

    value=$(normalize_super_date "$(prefs_value "${computed_key}")")
    if [[ -n "${value}" ]]; then
        echo "${value}"
        return 0
    fi

    if [[ -n "${days}" ]] && [[ "${days}" =~ ^[0-9]+$ ]] && [[ -n "${zero_date}" ]]; then
        zero_day="${zero_date%% *}"
        zero_day="${zero_day%%T*}"
        zero_day="${zero_day:0:10}"
        if [[ "${zero_day}" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]]; then
            # Explicit midnight — bare %Y-%m-%d fills time from the current clock.
            value=$(date -j -f "%Y-%m-%d %H:%M:%S" -v+"${days}"d "${zero_day} 00:00:00" "+%Y-%m-%d %H:%M:%S" 2>/dev/null) && {
                echo "${value}"
                return 0
            }
        fi
    fi
    return 0
}

# shortstatus is derived server-side from superstatus (Superman_model::deriveShortStatus).

# Best-effort newest macOS from SOFA cache when preference caches are absent (common on 6.x).
sofa_macos_latest_field() {
    local field="$1"

    [[ -z "${SOFA_MACOS_CACHE}" ]] && return 1
    [[ -z "${field}" ]] && return 1

    /usr/bin/python3 -c '
import json, sys
path, field = sys.argv[1], sys.argv[2]
try:
    with open(path) as fh:
        data = json.load(fh)
    versions = data.get("OSVersions") or []
    if not versions:
        sys.exit(1)
    latest = (versions[0] or {}).get("Latest") or {}
    value = latest.get(field) or ""
    if not value:
        sys.exit(1)
    print(value)
except Exception:
    sys.exit(1)
' "${SOFA_MACOS_CACHE}" "${field}" 2>/dev/null
}

# --- Initial Checks ---
create_cache_dir
resolve_super_paths

if super_is_installed; then
    SUPER_INSTALLED="1"
fi

# Local prefs are written by the super app; MDM may only ship Managed Preferences.
# Still collect when managed prefs exist (common before first run / without install).
if [[ -z "${PREFS_FILE}" ]] \
    && { [[ ! -f "${MANAGED_PREFS_FILE}" ]] || [[ ! -r "${MANAGED_PREFS_FILE}" ]]; }; then
    # No prefs at all: clear report. Do not write enabled=0 alone — that inflated
    # the Off widget while the listing (not_null version) hid those clients.
    : > "${OUTPUT_FILE}" 2>/dev/null
    exit 0
fi

# --- Data Collection ---
# Read preference values (try v6 keys first, then v5 aliases where renamed/removed).
# Migration map: Super-Friends/super-migration-managed-preferences-6.0.x.tsv
super_status=$(prefs_value SuperStatus)
version=$(prefs_value SuperVersion)
macos_version_cache=$(prefs_value macOSNewestVersionCache)
macos_marketing_cache=$(prefs_value macOSNewestMarketingNameCache)
if [[ -z "${macos_version_cache}" ]]; then
    macos_version_cache=$(sofa_macos_latest_field ProductVersion)
fi
if [[ -z "${macos_marketing_cache}" ]]; then
    macos_marketing_cache=$(sofa_macos_latest_field UpdateName)
fi
next_launch=$(prefs_value NextAutoLaunch)

enabled="0"
if super_is_enabled "${next_launch}"; then
    enabled="1"
fi
workflow_zero_date_start=$(prefs_value ScheduleZeroDateAutomaticStart)
if [[ -z "${workflow_zero_date_start}" ]]; then
    workflow_zero_date_start=$(prefs_value ScheduleZeroDateAutomaticRelease)
fi
workflow_zero_date=$(echo "${workflow_zero_date_start}" | while read -r date; do
    normalize_super_date "$date"
done)
# WorkflowZeroDateMacOSVersion and DownloadedMacOSASULastStartup are gone in 6.x — do not collect.
downloaded_label=$(prefs_value_any MacOSMSULabelDownloaded MacOSInstallerDownloaded DownloadedMacOSASULabel)
deadline_focus=$(prefs_value DeadlineDaysFocus)
deadline_hard=$(prefs_value DeadlineDaysHard)
deadline_soft=$(prefs_value DeadlineDaysSoft)
auth_save_password=$(prefs_bool_01 "$(prefs_value AuthAskUserToSavePassword)" 0)
install_major_upgrades=$(prefs_bool_01 "$(prefs_value InstallMacOSMajorUpgrades)" 0)
install_major_version_target=$(prefs_value InstallMacOSMajorVersionTarget)
install_non_system=$(prefs_bool_01 "$(prefs_value InstallNonSystemUpdatesWithoutRestarting)" 0)
# v6: InstallRapidSecurityResponses removed → InstallMacOSBSIUpdates (column name kept for schema)
install_rapid_responses=$(prefs_bool_01 "$(prefs_value_any InstallMacOSBSIUpdates InstallRapidSecurityResponses)" 0)
# Apple Zero Date: 5.x ScheduleZeroDateRelease, else invert 6.x ScheduleZeroDateDisableSOFA,
# else default ON for Super 6.x (SOFA zero-date is the default workflow).
schedule_zero_date_release_raw=$(prefs_value ScheduleZeroDateRelease)
schedule_zero_date_disable_sofa=$(prefs_value ScheduleZeroDateDisableSOFA)
if [[ -n "${schedule_zero_date_release_raw}" ]]; then
    schedule_zero_date_release=$(prefs_bool_01 "${schedule_zero_date_release_raw}" 0)
elif [[ -n "${schedule_zero_date_disable_sofa}" ]]; then
    if prefs_is_truthy "${schedule_zero_date_disable_sofa}"; then
        schedule_zero_date_release="0"
    else
        schedule_zero_date_release="1"
    fi
elif [[ "${version}" == 6.* ]] \
    || [[ "${PREFS_FILE}" == "/Library/Preferences/com.macjutsu.super.plist" ]] \
    || [[ "${PREFS_FILE}" == *"/Application Support/super/"* ]]; then
    # 6.x default workflow uses SOFA release zero dates.
    schedule_zero_date_release="1"
else
    schedule_zero_date_release="0"
fi
workflow_only_ddm=$(prefs_bool_01 "$(prefs_value WorkflowOnlyDDMEnforcement)" 0)
workflow_target=$(prefs_value WorkflowTarget)
# Soft/Hard Deadline columns: absolute date prefs, else Super's days→date cache,
# else zero date + DeadlineDays* (see resolve_deadline_date).
soft_deadline_date=$(resolve_deadline_date DeadlineDateSoft DeadlineDaysSoftDate "${deadline_soft}" "${workflow_zero_date}")
hard_deadline_date=$(resolve_deadline_date DeadlineDateHard DeadlineDaysHardDate "${deadline_hard}" "${workflow_zero_date}")

# Extract and remove timestamp from superstatus
# Super writes: "$(date +"%a %b %d %T"): <message>" via log_status().
if [[ "${super_status}" =~ ^([A-Za-z]{3}\ [A-Za-z]{3}\ [0-9]{2}\ [0-9]{2}:[0-9]{2}:[0-9]{2}) ]]; then
    status_timestamp="${BASH_REMATCH[1]}"
    # Remove timestamp prefix from superstatus
    super_status="${super_status#"$status_timestamp: "}"
else
    status_timestamp=""
fi

# --- Log Collection ---
MAX_SUPER_LOG_BYTES=60000
super_log=""

if [[ -n "${LOG_FILE}" ]] && [[ -f "${LOG_FILE}" ]] && [[ -r "${LOG_FILE}" ]]; then
    SEARCH_STRING="SUPER STARTUP"
    # Find the line number of the last occurrence of the search string in the log file
    LAST_OCCURRENCE=$(grep -n "$SEARCH_STRING" "$LOG_FILE" | tail -1 | cut -d ":" -f 1)

    if [[ -n "${LAST_OCCURRENCE}" ]]; then
        # Output the lines after the last occurrence of the search string
        super_log=$(tail -n +$((LAST_OCCURRENCE)) "$LOG_FILE" | grep -v "Defered by patch" | grep -v "LAUNCHDAEMON")

        # Remove computer name (hostname) from each line (format: date time hostname process: message)
        super_log=$(echo "$super_log" | sed -E 's/^([A-Za-z]{3} [A-Za-z]{3} [0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}) [^ ]+ /\1 /')

        # remove 'funny' chars
        super_log=$(echo "$super_log" | tr -d "\'\"\[\]" | grep -v "&lt;")
    fi
fi

# --- Output Generation ---
{
    # Always write these values
    write_output "enabled" "${enabled}"
    write_output "superstatus" "${super_status}"
    write_output "statustimestamp" "${status_timestamp}"
    write_output "version" "${version}"
    write_output "macosnewestversioncache" "${macos_version_cache}"
    write_output "macosnewestmarketingnamecache" "${macos_marketing_cache}"
    write_output "nextautolaunch" "${next_launch}"
    write_output "workflowzerodateautomatic" "${workflow_zero_date}"
    write_output "downloadedmacosasulabel" "${downloaded_label}"

    # Conditional writes
    write_output "deadlinedaysfocus" "${deadline_focus}"
    write_output "deadlinedayshard" "${deadline_hard}"
    write_output "deadlinedayssoft" "${deadline_soft}"
    write_output "authaskusertosavepassword" "${auth_save_password}"
    write_output "installmacosmajorupgrades" "${install_major_upgrades}"
    [[ -n "${install_major_version_target}" ]] && write_output "installmacosmajortarget" "${install_major_version_target}"
    write_output "installnonsystemupdateswithoutrestarting" "${install_non_system}"
    write_output "installrapidsecurityresponses" "${install_rapid_responses}"
    write_output "schedulezerodaterelease" "${schedule_zero_date_release}"
    write_output "workflowonlyddmenforcement" "${workflow_only_ddm}"
    write_output "workflowtarget" "${workflow_target}"
    write_output "deadlinedayssoftdate" "${soft_deadline_date}"
    write_output "deadlinedaysharddate" "${hard_deadline_date}"

    # Write log if available (base64 encoded to preserve line breaks)
    if [[ -n "${super_log}" ]]; then
        super_log=$(printf '%s' "${super_log}" | tail -c "${MAX_SUPER_LOG_BYTES}")
        encoded_log=$(printf '%s' "${super_log}" | base64 | tr -d '\n')
        write_output "superlog" "${encoded_log}"
    fi
} > "${OUTPUT_FILE}" 2>/dev/null || exit 0

exit 0
