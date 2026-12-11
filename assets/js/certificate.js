document.addEventListener('DOMContentLoaded', function () {
	var printButtons = document.querySelectorAll('.webtivus-cert-print-btn');
	printButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			window.print();
		});
	});
});
