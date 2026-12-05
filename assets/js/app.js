document.addEventListener("click", function (event) {
  const link = event.target.closest("[data-confirm]");
  if (link && !confirm(link.dataset.confirm)) event.preventDefault();
});

// Enrollment page: picking a student pre-selects that student's next term.
const nextTermSource = document.querySelector("[data-next-term]");
if (nextTermSource) {
  const termSelect = document.querySelector(nextTermSource.dataset.nextTerm);
  nextTermSource.addEventListener("change", function () {
    const opt = nextTermSource.selectedOptions[0];
    if (opt && opt.dataset.next && termSelect) termSelect.value = opt.dataset.next;
  });
}
