require(['jquery','mage/translate'], function($) {
    if (!$('ol.items > li.item.mst-nav__state-filter strong:contains("Catalogue")').length) {
        $('ol.items:has(li.item.mst-nav__state-filter)').before(`<strong class="catalogue-text">${$.mage.__("Catalogue")}</strong>`);
    }

    $('.filter-label').css('display','block');
    $('.filter-options-content').hide();

    $('.filter-options-title').click(function () {
        if($(this).hasClass('active')) {
            $(this).removeClass("active");
            $(this).next('.filter-options-content').hide();
        }
        else {
            $(this).addClass("active");
            $(this).next('.filter-options-content').show();
        }
    });

    if (screen.width <= 769) {
        $('#narrow-by-list').addClass('d-none');
        $('.filter-title').click(function () {
            if($('#narrow-by-list').hasClass('d-none')) {
                $('#narrow-by-list').removeClass('d-none');
            } else {
                $('#narrow-by-list').addClass('d-none');
            }
        })
    }else
    {
        $('.filter-content').removeClass('d-none');
    }

    $(document).ready(function() {
        let childElement = $('#m_show_in_stock_only\\[1\\]');
        if (childElement.length > 0) {
            let parentElement = childElement.parents().eq(4);
            parentElement.css('display', 'block');
        }



        function showTooltip(event) {
            removeSwatchElement();
            const target = $(event.target);
            const tooltipText = target.attr("option-label");

            let tooltipElement = target.next(".custom-color-tooltip");
            if (tooltipElement.length === 0) {
                tooltipElement = $("<div class='custom-color-tooltip'></div>");
                target.after(tooltipElement);
            }

            tooltipElement.text(tooltipText);
            const position = target.position();
            tooltipElement.css({
                top: position.top - tooltipElement.outerHeight() - 10,
                left: position.left - tooltipElement.outerWidth() / 2 + target.outerWidth() / 2,
            });
            tooltipElement.show();
        }

        function hideTooltip() {
            removeSwatchElement();
            $(".custom-color-tooltip").hide();
        }

        function removeSwatchElement(){
            const swatchOptionElement = document.querySelector(".swatch-option-tooltip");
            if (swatchOptionElement) {
                swatchOptionElement.remove();
            }
        }

        // Attach event handlers
        $(".swatch-option").on("mouseenter", showTooltip);
        $(".swatch-option").on("mouseleave", hideTooltip);
    });
});
