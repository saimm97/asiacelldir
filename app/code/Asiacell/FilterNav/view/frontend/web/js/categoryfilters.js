require(['jquery','mage/translate'], function($) {
    $('.mst-nav__state-filter').prepend(`<strong>${$.mage.__("Catalogue")}</strong>`);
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
        $('.filter-content').hide();
        $('.filter-title').click(function () {
            if($('.filter-content').is(':hidden')) {
                $('.filter-content').show();
            } else {
                $('.filter-content').hide();
            }
        })
    }

    $(document).ready(function() {
        let childElement = $('#m_show_in_stock_only\\[1\\]');
        if (childElement.length > 0) {
            let parentElement = childElement.parents().eq(4);
            parentElement.css('display', 'block');
        }

        const swatchOptionElement = document.querySelector(".swatch-option-tooltip");
        if (swatchOptionElement) {
            swatchOptionElement.remove();
        }

        function showTooltip(event) {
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
            $(".custom-color-tooltip").hide();
        }

        // Attach event handlers
        $(".swatch-option").on("mouseenter", showTooltip);
        $(".swatch-option").on("mouseleave", hideTooltip);
    });

});

var spanElement = document.querySelectorAll('.filter-value');
var anchorElement = document.querySelectorAll('.remove');

for (var i=0; i<spanElement.length; i++){
    spanElement[i].appendChild(document.createTextNode(' '));
    spanElement[i].appendChild(anchorElement[i]);
}
document.addEventListener('DOMContentLoaded', function() {
    let childElement = document.getElementById('m_show_in_stock_only[1]');
    if (childElement){
        let parentElement = childElement.parentNode;
        let secondParentElement = parentElement.parentNode;
        secondParentElement.classList.add('toggle-btn');
    }
});
