#!/bin/bash

# superman controller
CTL="${BASEURL}index.php?/module/superman/"

# Get the scripts in the proper directories
"${CURL[@]}" "${CTL}get_script/superman.sh" -o "${MUNKIPATH}preflight.d/superman.sh"

# Check exit status of curl
if [ $? = 0 ]; then
	# Make executable
	chmod a+x "${MUNKIPATH}preflight.d/superman.sh"

	# Set preference to include this file in the preflight check
	setreportpref "superman" "${CACHEPATH}superman.txt"

else
	echo "Failed to download all required components!"
	rm -f "${MUNKIPATH}preflight.d/superman.sh"

	# Signal that we had an error
	ERR=1
fi
