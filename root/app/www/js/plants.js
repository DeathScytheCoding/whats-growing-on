// Show only the fields that the chosen schedule uses. A hidden field is also disabled, so it is not sent or checked.
const taskForm = document.querySelector("#task-modal form");
const showScheduleFields = () =>
{
    const { schedule, start_at: startAt, duration_type: durationType } = taskForm.elements;
    const chosen = [schedule.value, `${schedule.value}-${startAt.value}`, `${schedule.value}-${durationType.value}`];
    taskForm.querySelectorAll("[data-shown-for]").forEach((group) =>
    {
        group.hidden = !group.dataset.shownFor.split(" ").some((choice) => chosen.includes(choice));
        group.querySelectorAll("input, select").forEach((field) =>
        {
            field.disabled = group.hidden;
        });
    });
};

// Fill a form's fields by name. Checkboxes are ticked for 1.
const fillFields = (form, values) =>
{
    for (const [key, value] of Object.entries(values))
    {
        const field = form.elements[key];
        if (field?.type === "checkbox")
        {
            field.checked = Number(value) === 1;
        }
        else if (field && key !== "csrf" && key !== "action")
        {
            field.value = value ?? "";
        }
    }
};

// A new task starts with its category's schedule, until the person changes the schedule themselves.
let hasOwnSchedule = false;
const useCategorySetup = () =>
{
    taskForm.querySelectorAll("[data-shown-for] input, [data-shown-for] select").forEach((field) =>
    {
        const firstOption = field.querySelector("option");
        field.value = firstOption ? firstOption.value : field.defaultValue;
    });
    fillFields(taskForm, JSON.parse(taskForm.elements.task_type.selectedOptions[0].dataset.setup));
};
taskForm.addEventListener("change", (event) =>
{
    if (event.target.name === "schedule" || event.target.closest("[data-shown-for]"))
    {
        hasOwnSchedule = true;
    }
    else if (event.target.name === "task_type" && !hasOwnSchedule)
    {
        useCategorySetup();
    }
    showScheduleFields();
});
showScheduleFields();

// Any button with data-form opens that form, filled from its data-values.
document.querySelectorAll("[data-form]").forEach((button) =>
{
    button.addEventListener("click", () =>
    {
        const name = button.dataset.form;
        const values = JSON.parse(button.dataset.values);
        const modal = document.getElementById(`${name}-modal`);
        const form = modal.querySelector("form");

        form.reset();
        form.elements.id.value = "";
        fillFields(form, values);
        hasOwnSchedule = "schedule" in values;
        showScheduleFields();

        const title = modal.querySelector(".modal-title");
        title.textContent = title.dataset.title || `${Number(values.id) ? "Edit" : "Add"} ${name}`;
        const alert = modal.querySelector(".alert");
        alert.textContent = button.dataset.error ?? "";
        alert.hidden = !button.dataset.error;

        bootstrap.Modal.getOrCreateInstance(modal).show();
    });
});

document.querySelectorAll(".modal").forEach((modal) =>
{
    modal.addEventListener("shown.bs.modal", () => modal.querySelector("input:not([type=hidden])").focus());
});

// Say that a picture is too large before spending time uploading it.
document.querySelectorAll("[data-max-bytes]").forEach((input) =>
{
    const check = () =>
    {
        const tooLarge = input.files[0]?.size > Number(input.dataset.maxBytes);
        input.setCustomValidity(tooLarge ? input.dataset.tooLarge : "");
    };
    input.addEventListener("change", check);
    input.form.addEventListener("reset", () => setTimeout(check));
});

document.querySelectorAll("[data-confirm]").forEach((form) =>
{
    form.addEventListener("submit", (event) =>
    {
        if (!confirm(form.dataset.confirm))
        {
            event.preventDefault();
        }
    });
});

document.getElementById("open-on-load")?.click();
