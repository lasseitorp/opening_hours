(function (Drupal, drupalSettings, once) {

  Drupal.behaviors.openingHoursToday = {
    attach: function (context) {
      once('opening-hours-today', '[data-opening-hours-today]', context).forEach(function (el) {
        var hideClosingTime = el.dataset.hideClosingTime === '1';
        var strings = drupalSettings.openingHours.strings;

        fetch(drupalSettings.openingHours.endpoint)
          .then(function (response) { return response.json(); })
          .then(function (data) {
            el.innerHTML = '';

            if (data.closed) {
              var closed = document.createElement('span');
              closed.className = 'opening-hours__text--closed';
              closed.textContent = strings.closed;
              el.appendChild(closed);
            }
            else {
              var label = document.createElement('span');
              label.className = 'opening-hours__text';
              label.textContent = (hideClosingTime ? strings.openTodayFrom : strings.openToday) + ':';
              el.appendChild(label);

              var time = document.createElement('span');
              time.className = 'opening-hours__time';
              time.textContent = hideClosingTime
                ? ' ' + data.opens
                : ' ' + data.opens + ' - ' + data.closes;
              el.appendChild(time);
            }
          })
          .catch(function () {
            // On error leave the element empty — better than showing stale data.
          });
      });
    }
  };

}(Drupal, drupalSettings, once));
