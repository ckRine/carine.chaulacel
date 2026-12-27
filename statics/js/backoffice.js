document.addEventListener('click', function (event) {
  var button = event.target.closest('[data-section-move]');
  if (button) {
    var card = button.closest('[data-section-card]');
    var list = card.parentElement;
    var cards = Array.prototype.slice.call(list.querySelectorAll('[data-section-card]'));
    var index = cards.indexOf(card);
    var destination = button.dataset.sectionMove === 'up' ? index - 1 : index + 1;

    if (destination >= 0 && destination < cards.length) {
      if (destination < index) {
        list.insertBefore(card, cards[destination]);
      } else {
        list.insertBefore(cards[destination], card);
      }

      Array.prototype.forEach.call(list.querySelectorAll('[data-section-card]'), function (section, sectionIndex) {
        section.querySelector('.section-order').value = (sectionIndex + 1) * 10;
      });
    }
  }

  var confirmForm = event.target.closest('form[data-confirm]');
  if (confirmForm && !window.confirm(confirmForm.dataset.confirm)) {
    event.preventDefault();
  }
});
