(function (Drupal, drupalSettings, once) {

  Drupal.behaviors.openingHoursToday = {
    attach: function (context) {
      // `once` internally calls getElementById which only exists on Document.
      // Normalise to document when context is a plain Element (Ajax/BigPipe).
      var ctx = (context && context.querySelectorAll) ? context : document;
      once('opening-hours-today', '[data-opening-hours-today]', ctx).forEach(function (el) {
        var hideClosingTime = el.dataset.hideClosingTime === '1';
        var strings = drupalSettings.openingHours.strings;

        // Skip copies that browsers stored while this was cached until midnight.
        fetch(drupalSettings.openingHours.endpoint, { cache: 'no-cache' })
          .then(function (response) { return response.json(); })
          .then(function (data) {
            var inner = el.querySelector('.opening-hours__inner') || el;
            inner.innerHTML = '';

            if (data.closed) {
              var closed = document.createElement('span');
              closed.className = 'opening-hours__text--closed';
              closed.textContent = strings.closed;
              inner.appendChild(closed);
            }
            else {
              var label = document.createElement('span');
              label.className = 'opening-hours__text';
              label.textContent = (hideClosingTime ? strings.openTodayFrom : strings.openToday) + ':';
              inner.appendChild(label);

              var time = document.createElement('span');
              time.className = 'opening-hours__time';
              time.textContent = hideClosingTime
                ? ' ' + data.opens
                : ' ' + data.opens + ' - ' + data.closes;
              inner.appendChild(time);
            }
          })
          .catch(function () {
            // On error leave the element empty — better than showing stale data.
          });
      });
    }
  };

}(Drupal, drupalSettings, once));
