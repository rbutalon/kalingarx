export function clearFormErrors(form) {
  for (const field of form.elements) {
    if (!field.setCustomValidity) continue;
    field.setCustomValidity("");
    field.removeAttribute("aria-invalid");
  }
}

export function validateForm(form) {
  clearFormErrors(form);
  for (const field of form.elements) {
    if (!field.willValidate) continue;
    if (["text", "email", "search", "textarea"].includes(field.type)) {
      field.value = field.value.trim();
      if (field.type === "email") field.value = field.value.toLowerCase();
    }
    // check lengths after trimming and for values filled by password managers.
    if (typeof field.value === "string" && field.value) {
      const length = Array.from(field.value).length;
      if (field.minLength > 0 && length < field.minLength) {
        field.setCustomValidity(`Use at least ${field.minLength} characters.`);
      } else if (field.maxLength >= 0 && length > field.maxLength) {
        field.setCustomValidity(`Use no more than ${field.maxLength} characters.`);
      }
    }
    if (field.type === "password") {
      const limit = field.autocomplete === "new-password" ? 72 : 4096;
      if (field.required && !field.value.trim()) {
        field.setCustomValidity("Enter your password.");
      } else if (field.value.includes("\0")) {
        field.setCustomValidity("Passwords cannot contain null characters.");
      } else if (new TextEncoder().encode(field.value).length > limit) {
        field.setCustomValidity(
          "This password is too long. Use fewer characters; emoji and accented letters use more space.",
        );
      }
    }
  }
  const password = form.elements.namedItem("password");
  const confirmation = form.elements.namedItem("password_confirmation");
  if (confirmation && confirmation.value !== password?.value) {
    confirmation.setCustomValidity("The passwords do not match.");
  }
  const start = form.elements.namedItem("start_date");
  const end = form.elements.namedItem("end_date");
  if (start?.value && end?.value && end.value < start.value) {
    end.setCustomValidity("The end date must be on or after the start date.");
  }
  for (const field of form.elements) {
    if (field.willValidate && !field.validity.valid) {
      field.setAttribute("aria-invalid", "true");
    }
  }
  return form.reportValidity();
}

export function showFieldErrors(form, errors = {}) {
  for (const [name, messages] of Object.entries(errors)) {
    const target = form.elements.namedItem(name.split(".")[0]);
    const field = target?.setCustomValidity ? target : target?.[0];
    if (!field?.setCustomValidity) continue;
    field.setCustomValidity(Array.isArray(messages) ? messages[0] : messages);
    field.setAttribute("aria-invalid", "true");
  }
  // wait for the busy fieldset to become enabled before focusing an error.
  requestAnimationFrame(() => form.reportValidity());
}

export function validResetLink(params) {
  const email = params.get("email") || "";
  return (
    params.getAll("token").length === 1 &&
    params.getAll("email").length === 1 &&
    /^[a-f0-9]{64}$/.test(params.get("token") || "") &&
    email.length <= 255 &&
    /^[^\s@]+@[^\s@]+$/.test(email)
  );
}
