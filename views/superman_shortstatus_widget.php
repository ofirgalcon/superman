<div class="col-lg-4 col-md-6">
    <div class="panel panel-default" id="superman-shortstatus-scrollbox-widget">
        <div
            class="panel-heading"
            data-toggle="tooltip"
            data-placement="top"
            data-i18n="[title]superman.widget.shortstatus_tooltip"
            data-container="body">
            <h3 class="panel-title"><i class="fa fa-laptop"></i>
                <span data-i18n="superman.widget.shortstatus_title"></span>
                <list-link data-url="/show/listing/superman/superman"></list-link>
            </h3>
        </div>
        <div class="list-group scroll-box"></div>
    </div><!-- /panel -->
</div><!-- /col -->

<style>
/* Links stay clickable; kill list-group hover flash (theme-safe via inline lock below). */
#superman-shortstatus-scrollbox-widget a.list-group-item:hover,
#superman-shortstatus-scrollbox-widget a.list-group-item:focus {
    text-decoration: none;
}
</style>

<script>
$(document).on('appUpdate', function() {
    var $widget = $('#superman-shortstatus-scrollbox-widget');
    var box = $widget.find('div.scroll-box');
    var listingLink = '/show/listing/superman/superman';

    $widget.find('[data-toggle="tooltip"]').tooltip({
        placement: 'top',
        container: 'body'
    });

    $.getJSON(appUrl + '/module/superman/get_list/shortstatus', function(data) {
        box.empty();

        if (!data || !data.length) {
            box.append('<span class="list-group-item">' + i18n.t('no_clients') + '</span>');
            return;
        }

        $.each(data, function(i, d) {
            var label = d.label;
            if (!label) {
                box.append('<span class="list-group-item">' + i18n.t('empty') + '</span>');
                return;
            }

            var itemClass = 'list-group-item';
            if (d.class && d.class !== 'default') {
                itemClass += ' list-group-item-' + d.class;
            }

            var badge = '<span class="badge pull-right">' + d.count + '</span>';
            var href = appUrl + listingLink + '#' + encodeURIComponent('shortstatus=' + label);
            var $item = $('<a>')
                .addClass(itemClass)
                .attr('href', href)
                .attr('title', label)
                .append($('<span>').addClass('mr-scrollbox-label').text(label))
                .append(badge);

            box.append($item);
            // Inline colors beat theme :hover rules so severity tint stays put.
            var cs = window.getComputedStyle($item[0]);
            $item[0].style.backgroundColor = cs.backgroundColor;
            $item[0].style.color = cs.color;
        });
    });
});
</script>
