(function () {
  document.querySelectorAll("[data-lpt-exercise-draw]").forEach((draw) => {
    const count = Number(draw.dataset.lptExerciseDraw);
    const picker = draw.querySelector("[data-lpt-picker]");
    const gym = picker.querySelector("[data-lpt-gym]");
    const button = picker.querySelector("[data-lpt-pick]");
    const status = picker.querySelector("[data-lpt-status]");
    const results = picker.querySelector("[data-lpt-results]");
    const exercises = new Map();

    draw
      .querySelectorAll(
        ":scope > [data-lpt-instructions] > [data-lpt-equipment]:not([data-lpt-excluded])",
      )
      .forEach((section) => {
        const title = section.querySelector(":scope > [data-lpt-exercise-title]");
        if (section.id && title && !exercises.has(section.id)) {
          exercises.set(section.id, {
            title: title.textContent,
            equipment: section.dataset.lptEquipment,
          });
        }
      });

    function clearResults() {
      results.replaceChildren();
      results.hidden = true;
      status.hidden = true;
    }

    gym?.addEventListener("change", clearResults);
    button.addEventListener("click", () => {
      const available = Array.from(exercises).filter(
        ([, { equipment }]) =>
          !gym || equipment === "outside-gym" || (gym.checked && equipment === "gym"),
      );
      const size = Math.min(count, available.length);
      const items = [];

      for (let index = 0; index < size; index++) {
        const random = Math.floor(Math.random() * available.length);
        const [[anchor, { title }]] = available.splice(random, 1);
        const link = document.createElement("a");
        link.href = `#${anchor}`;
        link.textContent = title;
        const item = document.createElement("li");
        item.append(link);
        items.push(item);
      }

      results.replaceChildren(...items);
      results.hidden = size === 0;
      status.hidden = size >= count;
      if (size === 0) {
        status.textContent = "Er zijn geen oefeningen beschikbaar.";
      } else if (size < count) {
        status.textContent =
          size === 1 ? "Er is 1 oefening beschikbaar." : `Er zijn ${size} oefeningen beschikbaar.`;
      }
    });

    picker.hidden = false;
  });
})();
