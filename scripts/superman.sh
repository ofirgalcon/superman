#!/bin/bash

# Script to collect Super preferences and cache data
# Compatible with super 5.x (/Library/Management/super) and 6.x
# (/Library/Application Support/super + /Library/Preferences).
# Author: Ofir
# Version: 12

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

prefs_value() {
    local key="$1"
    local managed_value=""

    if [[ -f "${MANAGED_PREFS_FILE}" ]] && [[ -r "${MANAGED_PREFS_FILE}" ]]; then
        managed_value=$(defaults read "${MANAGED_PREFS_FILE}" "${key}" 2>/dev/null)
        if [[ $? -eq 0 ]]; then
            echo "${managed_value}"
            return 0
        fi
    fi

    if [[ -n "${PREFS_FILE}" ]]; then
        defaults read "${PREFS_FILE}" "${key}" 2>/dev/null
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

# Map SuperStatus to a shortstatus bucket.
# Accepts body with or without the leading "Day Mon DD HH:MM:SS: " timestamp.
# Prefer super's own prefixes (Inactive Error / Inactive / Pending / Running).
# Order matters: Complete before Inactive/Pending; Inactive Error before Inactive.
derive_short_status() {
    local status="${1:-}"

    if [[ -z "${status}" ]]; then
        echo ""
        return 0
    fi

    # Tolerate unstripped SuperStatus (older clients / direct prefs dumps).
    if [[ "${status}" =~ ^([A-Za-z]{3}\ [A-Za-z]{3}\ [0-9]{2}\ [0-9]{2}:[0-9]{2}:[0-9]{2}) ]]; then
        status="${status#"${BASH_REMATCH[1]}: "}"
    fi

    if [[ -z "${status}" ]]; then
        echo ""
        return 0
    fi
    if [[ "${status}" == *"Full super workflow complete!"* ]]; then
        echo "Complete"
        return 0
    fi
    if [[ "${status}" == "Inactive Error:"* ]]; then
        echo "Failed"
        return 0
    fi
    if [[ "${status}" == "Inactive:"* ]]; then
        echo "Inactive"
        return 0
    fi
    if [[ "${status}" == "Running:"* ]]; then
        if [[ "${status}" == *"Dialog"* ]]; then
            echo "Dialog"
        elif [[ "${status}" == *"Startup workflow"* ]]; then
            echo "Startup"
        elif [[ "${status}" == *[Dd]ownload* ]]; then
            echo "Download"
        else
            echo "Running"
        fi
        return 0
    fi
    if [[ "${status}" == "Pending:"* ]]; then
        if [[ "${status}" == *"User chose to defer"* ]] || \
           [[ "${status}" == *"automatically chose to defer"* ]] || \
           [[ "${status}" == *"Automatic user focus deferral"* ]] || \
           [[ "${status}" == *"Automatic deferred start"* ]] || \
           [[ "${status}" == *"schedule workflow active deferral"* ]]; then
            echo "Deferred"
        elif [[ "${status}" == *[Aa]uthentication* ]]; then
            echo "Authentication"
        else
            echo "Pending"
        fi
        return 0
    fi

    # Legacy / unexpected strings without super prefixes
    case "${status}" in
        *fail*|*unavailable*|*Error:*) echo "Failed" ;;
        *[Aa]uthentication*)           echo "Authentication" ;;
        *Dialog*)                      echo "Dialog" ;;
        *[Dd]efer*)                    echo "Deferred" ;;
        *[Dd]ownload*)                 echo "Download" ;;
        *"Startup workflow"*)          echo "Startup" ;;
        *)                             echo "Other" ;;
    esac
}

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

if [[ -z "${PREFS_FILE}" ]]; then
    # No prefs: clear report. Do not write enabled=0 alone — that inflated the
    # Off widget while the listing (not_null version) hid those clients.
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
workflow_zero_version=$(prefs_value WorkflowZeroDateMacOSVersion)
downloaded_label=$(prefs_value_any MacOSMSULabelDownloaded MacOSInstallerDownloaded DownloadedMacOSASULabel)
downloaded_last_startup=$(prefs_value DownloadedMacOSASULastStartup)
deadline_focus=$(prefs_value DeadlineDaysFocus)
deadline_hard=$(prefs_value DeadlineDaysHard)
deadline_soft=$(prefs_value DeadlineDaysSoft)
auth_save_password=$(prefs_value AuthAskUserToSavePassword || echo "0")
install_major_upgrades=$(prefs_value InstallMacOSMajorUpgrades || echo "0")
install_major_version_target=$(prefs_value InstallMacOSMajorVersionTarget)
install_non_system=$(prefs_value InstallNonSystemUpdatesWithoutRestarting)
# v6: InstallRapidSecurityResponses removed → InstallMacOSBSIUpdates
install_rapid_responses=$(prefs_value_any InstallMacOSBSIUpdates InstallRapidSecurityResponses || echo "0")
# v6: ScheduleZeroDateRelease removed (SOFA-integrated); still report if present on 5.x / legacy profiles
schedule_zero_date_release=$(prefs_value ScheduleZeroDateRelease || echo "0")
workflow_target=$(prefs_value WorkflowTarget)
# Absolute date deadlines (not days-from-zero). Keys are DeadlineDate*, not DeadlineDays*Date.
soft_deadline_date=$(normalize_super_date "$(prefs_value DeadlineDateSoft)")
hard_deadline_date=$(normalize_super_date "$(prefs_value DeadlineDateHard)")

# Extract and remove timestamp from superstatus
# Super writes: "$(date +"%a %b %d %T"): <message>" via log_status().
if [[ "${super_status}" =~ ^([A-Za-z]{3}\ [A-Za-z]{3}\ [0-9]{2}\ [0-9]{2}:[0-9]{2}:[0-9]{2}) ]]; then
    status_timestamp="${BASH_REMATCH[1]}"
    # Remove timestamp prefix from superstatus
    super_status="${super_status#"$status_timestamp: "}"
else
    status_timestamp=""
fi

# --- Status Determination ---
short_status=$(derive_short_status "${super_status}")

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
    write_output "shortstatus" "${short_status}"
    write_output "version" "${version}"
    write_output "macosnewestversioncache" "${macos_version_cache}"
    write_output "macosnewestmarketingnamecache" "${macos_marketing_cache}"
    write_output "nextautolaunch" "${next_launch}"
    write_output "workflowzerodateautomatic" "${workflow_zero_date}"
    write_output "workflowzerodatemacosversion" "${workflow_zero_version}"
    write_output "downloadedmacosasulabel" "${downloaded_label}"
    write_output "dloadedmacosasulaststartup" "${downloaded_last_startup}"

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
