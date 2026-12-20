/* global $ */
$('form').on('submit', function (event) {
  event.preventDefault();
  const form = this;
  const button = $('button');
  if (button.prop('disabled')) return;
  const error = $('[role=alert]').text('');
  for (const key of ['pdf', 'video']) {
    const input = form.elements[key];
    if (input.files[0].size > Number(input.dataset.limit) * 1048576) {
      error.text('Choose a smaller ' + key + ' file.');
      return;
    }
  }
  const data = new FormData(form);
  button.prop('disabled', true).text('Checking capacity…');
  function reset() {
    button.prop('disabled', false).text('Submit application →');
  }
  function failed(xhr) {
    const message = xhr.responseJSON?.error || 'Connection interrupted. Retry this form to recover your receipt.';
    $('progress').prop('hidden', true);
    const seconds = Number(xhr.getResponseHeader('Retry-After'));
    if (seconds > 0) {
      error.text(message + ' Retry in ' + seconds + ' seconds. Your files will not be resent automatically.');
      button.text('Please wait…');
      setTimeout(() => { error.text('You can retry now.'); reset(); }, seconds * 1000);
    } else {
      error.text(message);
      reset();
    }
  }
  const open = result => location.assign('/?ref=' + encodeURIComponent(result.reference));
  $.post('/reserve.php', {csrf:data.get('csrf'), request:data.get('request'),
    pdf_bytes:data.get('pdf').size,video_bytes:data.get('video').size}, null, 'json')
    .done(result => {
      if (result.reference) return open(result);
      button.text('Submitting…');
      $.ajax({
        url: form.action, method: 'POST', data,
        processData: false, contentType: false, dataType: 'json',
        xhr() {
          const xhr = $.ajaxSettings.xhr();
          xhr.upload.onprogress = e => {
            if (e.lengthComputable) $('progress').prop('hidden', false).val(100 * e.loaded / e.total);
          };
          return xhr;
        }
      }).done(open).fail(failed);
    }).fail(failed);
});
