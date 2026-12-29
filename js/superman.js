var supermanBlankZero = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text().trim();
    if (colvar === '0') {
        col.html('');
    }
}

// Bootstrap label class for shortstatus buckets derived server-side from SuperStatus.
var supermanShortStatusClass = function(value) {
    switch (value) {
        case 'Complete':
            return 'success';
        case 'Failed':
            return 'danger';
        case 'Authentication':
        case 'Storage':
        case 'Power Required':
        case 'No User':
        case 'Check Failed':
        case 'Download Failed':
        case 'Install Failed':
        case 'Installer Failed':
            return 'warning';
        case 'Deferred':
        case 'Dialog':
        case 'Pending':
        case 'Download':
        case 'Running':
        case 'Startup':
        case 'DDM':
            return 'info';
        case 'Inactive':
        case 'Other':
        case '':
            return 'default';
        default:
            return 'info';
    }
};

var formatSupermanShortStatusLabel = function(value) {
    value = (value || '').toString().trim();
    if (value === '') {
        return '';
    }
    return mr.label(i18n.t(value), supermanShortStatusClass(value));
};

var formatTableCellStatus = function(col, row) {
    var cell = $(row.cells[col]),
        value = cell.text().trim();
    cell.html(formatSupermanShortStatusLabel(value));
}

// Filters

var apple_zero_date_filter = function(colNumber, d){
    // Look for 'not current' keyword
    if(d.search.value.match(/^local_zero_date$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '!= 1';
        // Clear global search
        d.search.value = '';
    }

    // Look for 'current' keyword
    if(d.search.value.match(/^apple_zero_date$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '= 1';
        // Clear global search
        d.search.value = '';
    }
}

// Scrollbox widgets use search_prefix "column=value" so drill-down
// hits only that listing column (not a global LIKE across all fields).
// Pass the raw value (no "= " prefix): Tablequery treats "= 2026-12-08"
// as a failed numeric op and equals-matches the whole string including "=".
var supermanColumnEqualsFilter = function(prefix, colNumber, d){
    if(d.search.value.indexOf(prefix) === 0)
    {
        var value = d.search.value.substring(prefix.length);
        d.columns[colNumber].search.value = value;
        d.search.value = '';
    }
}

var installmacosmajortarget_filter = function(colNumber, d){
    supermanColumnEqualsFilter('installmacosmajortarget=', colNumber, d);
}

var deadlinedayssoftdate_filter = function(colNumber, d){
    supermanColumnEqualsFilter('deadlinedayssoftdate=', colNumber, d);
}

var deadlinedaysharddate_filter = function(colNumber, d){
    supermanColumnEqualsFilter('deadlinedaysharddate=', colNumber, d);
}

var shortstatus_filter = function(colNumber, d){
    supermanColumnEqualsFilter('shortstatus=', colNumber, d);
}

var version_filter = function(colNumber, d){
    supermanColumnEqualsFilter('version=', colNumber, d);
}

var workflowtarget_filter = function(colNumber, d){
    supermanColumnEqualsFilter('workflowtarget=', colNumber, d);
}

var enabled_filter = function(colNumber, d){
    if(d.search.value.match(/^enabled_off$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }

    if(d.search.value.match(/^enabled_on$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }

    if(d.search.value.match(/^enabled_unknown$/))
    {
        d.columns[colNumber].search.value = 'IS NULL';
        d.search.value = '';
    }
}

var authaskusertosavepassword_filter = function(colNumber, d){
    // Look for 'auth_off' keyword
    if(d.search.value.match(/^auth_off$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '= 0';
        // Clear global search
        d.search.value = '';
    }

    // Look for 'auth_on' keyword
    if(d.search.value.match(/^auth_on$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '= 1';
        // Clear global search
        d.search.value = '';
    }
}

var workflowonlyddmenforcement_filter = function(colNumber, d){
    if(d.search.value.match(/^ddm_only_off$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }

    if(d.search.value.match(/^ddm_only_on$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
}

var schedulezerodaterelease_filter = function(colNumber, d){
    // Look for 'local_zero_date' keyword
    if(d.search.value.match(/^local_zero_date$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '= 0';
        // Clear global search
        d.search.value = '';
    }

    // Look for 'apple_zero_date' keyword
    if(d.search.value.match(/^apple_zero_date$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '= 1';
        // Clear global search
        d.search.value = '';
    }
}

var supermanYesNo = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    colvar = colvar != '1' ? '<span class="label label-danger">'+i18n.t('No')+'</span>' :
    colvar = (colvar == '1' ? '<span class="label label-success">'+i18n.t('Yes')+'</span>' : colvar)
    col.html(colvar)
}

// DDM Enforcement Only: Off is normal (not a failure) — grey No, green Yes.
var supermanDdmOnlyYesNo = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text().trim();
    if (colvar === '1') {
        col.html('<span class="label label-success">'+i18n.t('Yes')+'</span>');
    } else if (colvar === '0') {
        col.html('<span class="label label-default">'+i18n.t('No')+'</span>');
    } else {
        col.html('');
    }
}

// Empty/unknown stays blank; only explicit 0/1 show No/Yes.
var supermanEnabledYesNo = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text().trim();
    if (colvar === '1') {
        col.html('<span class="label label-success">'+i18n.t('Yes')+'</span>');
    } else if (colvar === '0') {
        col.html('<span class="label label-danger">'+i18n.t('No')+'</span>');
    } else {
        col.html('');
    }
}
