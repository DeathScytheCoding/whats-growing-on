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
