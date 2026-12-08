/**
 * @file
 * Glossary tooltip behaviour.
 */

(function ($, Drupal, once) {
  'use strict';

  const tooltipSelector = '[data-glossary-tooltip]';
  const triggerSelector = '.glossary-tooltip__trigger';
  // Minimal distance between the panel and the viewport edge, px.
  const margin = 14;

  // Keeps the panel inside the viewport: shifts it horizontally and shows
  // it below the word when there is no room above.
  function position($tooltip) {
    const $panel = $tooltip.find('.glossary-tooltip__panel');
    const $window = $(window);

    $tooltip
      .css('--glossary-tooltip-shift', '0px')
      .removeClass('is-below');

    // offset() is relative to the document, so subtract the scroll position.
    const offset = $panel.offset();
    const left = offset.left - $window.scrollLeft();
    const right = left + $panel.outerWidth();
    const top = offset.top - $window.scrollTop();
    // Positive shift moves the panel right, negative moves it left.
    const overflowRight = Math.min(0, $window.width() - margin - right);
    const shift = Math.max(margin - left, overflowRight);

    $tooltip
      .css('--glossary-tooltip-shift', `${shift}px`)
      .toggleClass('is-below', top < margin);
  }

  // Opens or closes a tooltip. Opening one closes any other open tooltip.
  function toggle($tooltip, open) {
    if (open) {
      if ($tooltip.hasClass('is-open')) {
        return;
      }
      toggle($(`${tooltipSelector}.is-open`), false);
    }
    $tooltip
      .toggleClass('is-open', open)
      .find(triggerSelector)
      .attr('aria-expanded', open);
    if (open) {
      position($tooltip);
    }
  }

  // Closes the open tooltip on a click or tap anywhere else on the page.
  function onDocumentClick(event) {
    if (!$(event.target).closest(tooltipSelector).length) {
      toggle($(`${tooltipSelector}.is-open`), false);
    }
  }

  function onTriggerClick() {
    toggle($(this).closest(tooltipSelector), true);
  }

  function onMouseEnter() {
    toggle($(this), true);
  }

  function onMouseLeave() {
    // Keyboard users keep the tooltip while focus is inside it.
    if (!$.contains(this, document.activeElement)) {
      toggle($(this), false);
    }
  }

  function onFocusIn(event) {
    // Focus moving inside the tooltip (e.g. back to the trigger after Esc)
    // must not reopen it.
    if (!$.contains(this, event.relatedTarget)) {
      toggle($(this), true);
    }
  }

  function onFocusOut(event) {
    if (!$.contains(this, event.relatedTarget)) {
      toggle($(this), false);
    }
  }

  // Esc closes the open tooltip, also one opened by hover without focus.
  function onKeyDown(event) {
    const $tooltip = $(`${tooltipSelector}.is-open`);
    if (event.key !== 'Escape' || !$tooltip.length) {
      return;
    }
    const hasFocus = $tooltip.has(document.activeElement).length;
    toggle($tooltip, false);
    if (hasFocus) {
      // Native focus(): jQuery .trigger('focus') on an already focused
      // trigger would fire focusin and reopen the tooltip.
      $tooltip.find(triggerSelector).get(0).focus();
    }
  }

  Drupal.behaviors.glossaryTooltip = {
    attach: function (context) {
      $(once('glossary-tooltip', tooltipSelector, context))
        .on('mouseenter', onMouseEnter)
        .on('mouseleave', onMouseLeave)
        .on('focusin', onFocusIn)
        .on('focusout', onFocusOut)
        .find(triggerSelector)
        .on('click', onTriggerClick);

      $(once('glossary-tooltip-document', 'html', context)).each(function () {
        $(document)
          .on('keydown.glossaryTooltip', onKeyDown)
          .on('click.glossaryTooltip', onDocumentClick);
      });
    },
  };
})(jQuery, Drupal, once);
