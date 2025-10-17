(function ($) {
    'use strict';

    function getNextIndex(container) {
        var indexes = container.find('.smart-awards-question-row').map(function () {
            var value = parseInt($(this).attr('data-index'), 10);
            return isNaN(value) ? 0 : value;
        }).get();

        if (!indexes.length) {
            return 0;
        }

        return Math.max.apply(null, indexes) + 1;
    }

    function replacePlaceholders(template, category, index) {
        return template
            .replace(/__category__/g, category)
            .replace(/__index__/g, index);
    }

    function bindEvents(scope) {
        scope.on('click', '.add-question', function (event) {
            event.preventDefault();
            var category = $(this).data('category');
            var container = $('.smart-awards-questions[data-category="' + category + '"]');
            var template = $('#smart-awards-question-template').html();
            var index = getNextIndex(container);
            var content = replacePlaceholders(template, category, index);

            container.append(content);
        });

        scope.on('click', '.remove-question', function (event) {
            event.preventDefault();
            $(this).closest('.smart-awards-question-row').remove();
        });
    }

    $(document).ready(function () {
        bindEvents($(document));
    });
})(jQuery);
