/* global $ */
$('form').on('submit', function (event) {
  event.preventDefault();
  const button = $('button');
  const error = $('[role=alert]').text('');
  for (const [key, limit] of [['pdf', 5], ['video', 30]]) {
    if (this.elements[key].files[0].size > limit * 1048576) {
      error.text('Choose a smaller ' + key + ' file.');
      return;
    }
  }
  button.prop('disabled', true).text('Submitting…');
  $.ajax({
    url: this.action, method: 'POST', data: new FormData(this),
    processData: false, contentType: false, dataType: 'json',
    xhr() {
      const xhr = $.ajaxSettings.xhr();
      xhr.upload.onprogress = e => {
        if (e.lengthComputable) $('progress').prop('hidden', false).val(100 * e.loaded / e.total);
      };
      return xhr;
    }
  }).done(data => location.assign('/?ref=' + encodeURIComponent(data.reference)))
    .fail(xhr => {
      error.text(xhr.responseJSON?.error || 'Upload failed. Please try again.');
      $('progress').prop('hidden', true);
      button.prop('disabled', false).text('Submit application →');
    });
});
