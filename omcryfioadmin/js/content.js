/*
 * Fetches the center of the page and puts it in the frame. jQuery inserts it
 * because it also runs the scripts that Dolibarr adds to its own widgets.
 */
jQuery(function ($) {
	var url = new URL(window.location.href);
	url.searchParams.set('part', 'content');

	fetch(url, {credentials: 'same-origin'})
		.then(function (response) {
			// Without this header the answer is not a center: a sign-in page or an error.
			if (!response.ok || !response.headers.has('X-Omcryfio-Content')) {
				throw new Error('No content');
			}
			return response.text();
		})
		.then(function (html) {
			var loading = $('#omcryfioadmin-loading');
			// The center brings its own title.
			loading.prevAll('table.table-fiche-title').remove();
			loading.replaceWith(html);
		})
		.catch(function () {
			$('#omcryfioadmin-loading').replaceWith($('#omcryfioadmin-load-failed').html());
		});
});
