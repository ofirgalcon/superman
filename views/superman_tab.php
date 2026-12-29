<div id="superman-tab"></div>
<script src="<?=url('module/superman/js/superman')?>"></script>

<div id="lister" style="font-size: large; float: right;">
    <a href="<?php echo url('show/listing/superman/superman'); ?>" title="List">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="<?php echo url('show/report/superman/superman'); ?>" title="Report">
    <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>
<h2><i class="fa fa-superpowers"></i> <span data-i18n="superman.title"></span></h2>

<table id="superman-tab-table" style="max-width:1040px;">
    <tbody></tbody>
</table>
<style>
#superman-tab-table th:first-child {
    min-width: 270px;
}
</style>

<script>
$(document).on('appReady', function(){
    $.getJSON(appUrl + '/module/superman/get_data/' + serialNumber, function(data){
        var table = $('#superman-tab-table');
        var tbody = table.find('tbody');
        // Define column order and skip list
        var columnOrder = [
            'enabled',
            'statustimestamp',
            'shortstatus',
            'superstatus',
            'nextautolaunch',
            'workflowzerodateautomatic',
            'deadlinedaysfocus',
            'deadlinedayssoft',
            'deadlinedayshard',
            'deadlinedayssoftdate',
            'deadlinedaysharddate',
            'schedulezerodaterelease',
            'workflowonlyddmenforcement',
            'authaskusertosavepassword',
            'installmacosmajorupgrades',
            'installmacosmajortarget',
            'installnonsystemupdateswithoutrestarting',
            'installrapidsecurityresponses',
            'workflowtarget',
            'version'
        ];
        
        // Permanent skip list (legacy/empty on 6.x or shown elsewhere)
        var skipKeys = [
            'dloadedmacosasulaststartup',
            'macosnewestversioncache',
            'macosnewestmarketingnamecache',
            'workflowzerodatemacosversion',
            'downloadedmacosasulabel',
            'superlog'
        ];

        // Create a native document fragment to reduce DOM thrashing
        var fragment = document.createDocumentFragment();

        // Process columns in order
        columnOrder.forEach(function(key) {
            // Skip if in skip list or missing in data
            if (skipKeys.includes(key) || !data.hasOwnProperty(key)) return;

            var val = data[key];
            var th = $('<th>').text(i18n.t('superman.column.' + key));
            var td = $('<td>');

            // Handle special formatting
            if (key === 'shortstatus') {
                var labelHtml = (typeof formatSupermanShortStatusLabel === 'function')
                    ? formatSupermanShortStatusLabel(val)
                    : '';
                if (labelHtml) {
                    td.html(labelHtml);
                }
            }
            else if ([
                'enabled',
                'authaskusertosavepassword',
                'installmacosmajorupgrades',
                'installnonsystemupdateswithoutrestarting',
                'installrapidsecurityresponses',
                'schedulezerodaterelease',
                'workflowonlyddmenforcement'
            ].includes(key)) {
                var on = val === true || val === 1 || val === '1';
                var off = val === false || val === 0 || val === '0';
                if (on || off) {
                    // DDM-only Off is the normal mode — not a failure (default, not danger).
                    var offClass = (key === 'workflowonlyddmenforcement')
                        ? 'label label-default'
                        : 'label label-danger';
                    td.append(
                        $('<span>')
                            .addClass(on ? 'label label-success' : offClass)
                            .text(i18n.t(on ? 'yes' : 'no'))
                    );
                } else if (val !== null && val !== undefined && val !== '') {
                    td.append($('<span>').addClass('label label-info').text(val));
                }
            }
            else if (key === 'workflowtarget' && (val === '0' || val === 0)) {
                td.text('');
            }
            else {
                td.text(val);
            }

            var tr = $('<tr>').append(th, td);
            fragment.appendChild(tr[0]);
        });

        // Append once into tbody
        tbody[0].appendChild(fragment);
        
        // Display log if available (as last table row)
        if (data.superlog && data.superlog.trim() !== '') {
            var logRow = $('<tr>');
            var logTh = $('<th>').text(i18n.t('superman.column.superlog'));
            var logTd = $('<td>');
            var logContent = $('<pre>').css({
                'max-height': '600px',
                'overflow-y': 'auto',
                'white-space': 'pre-wrap',
                'word-wrap': 'break-word',
                'font-size': '10px',
                'font-family': 'monospace',
                'margin': '0',
                'background': 'transparent',
                'border': 'none',
                'padding': '0',
                'color': 'inherit'
            }).text(data.superlog);
            
            logTd.append(logContent);
            logRow.append(logTh).append(logTd);
            table.append(logRow);
        }
    });
});
</script>