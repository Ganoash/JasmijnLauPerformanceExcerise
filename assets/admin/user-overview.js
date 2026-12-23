document.addEventListener('click', (event) => {
	const open = event.target.closest('.lpt-notes-open');
	if (open) {
		document.getElementById(open.dataset.dialog).showModal();
	}
	const close = event.target.closest('.lpt-notes-close');
	if (close) {
		close.closest('dialog').close();
	}
});
