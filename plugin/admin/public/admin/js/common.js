/**
 * 浏览页面顶部搜索框展开收回控制
 */
function toggleSearchFormShow()
{
    let $ = layui.$;
    let items = $('.top-search-from .layui-form-item');
    if (items.length <= 2) {
        if (items.length <= 1) $('.top-search-from').parent().parent().remove();
        return;
    }
    let btns = $('.top-search-from .toggle-btn a');
    let toggle = toggleSearchFormShow;
    if (typeof toggle.hide === 'undefined') {
        btns.on('click', function () {
            toggle();
        });
    }
    let countPerRow = parseInt($('.top-search-from').width()/$('.layui-form-item').width());
    if (items.length <= countPerRow) {
        return;
    }
    btns.removeClass('layui-hide');
    toggle.hide = !toggle.hide;
    if (toggle.hide) {
        for (let i = countPerRow - 1; i < items.length - 1; i++) {
            $(items[i]).hide();
        }
        return $('.top-search-from .toggle-btn a:last').addClass('layui-hide');
    }
    items.show();
    $('.top-search-from .toggle-btn a:first').addClass('layui-hide');
}

layui.$(function () {
    toggleSearchFormShow();
});


/**
 * 服务端排序沿用表格当前已提交的筛选条件。
 */
function reloadTableOnSort(obj) {
    layui.table.reload(obj.config.id, {
        initSort: {field: obj.field, type: obj.type},
        scrollPos: "fixed",
        where: Object.assign({}, obj.config.where, {
            field: obj.field,
            order: obj.type
        })
    });
}

/**
 * 查询仅沿用当前排序，筛选条件以本次提交为准。
 */
function getTableQueryWhere(tableId, fields) {
    const sort = layui.table.getOptions(tableId).initSort;
    if (!sort || !sort.type) {
        return fields;
    }
    return Object.assign({}, fields, {field: sort.field, order: sort.type});
}
