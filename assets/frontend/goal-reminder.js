(function () {
  const dialog = document.querySelector("[data-lpt-goal-reminder]");
  if (!dialog || typeof dialog.showModal !== "function") {
    return;
  }

  const storageKey = "lpt-goal-reminder-dismissed";
  const sessionKey = dialog.dataset.lptGoalReminder;

  try {
    if (window.localStorage.getItem(storageKey) === sessionKey) {
      return;
    }
  } catch {
    // The dialog can still open when browser storage is blocked.
  }

  dialog.querySelector(".lpt-goal-actions a")?.addEventListener("click", () => {
    dialog.close();
  });

  dialog.showModal();
  try {
    window.localStorage.setItem(storageKey, sessionKey);
  } catch {
    // The reminder can still be used when browser storage is blocked.
  }
})();
