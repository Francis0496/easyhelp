# Phase 18A organizational IAM checklist

- [ ] Sign in as `super.admin` and open `/admin/iam`.
- [ ] Create a fictional department under an active organization.
- [ ] Create a fictional position in that department.
- [ ] Assign an existing fictional staff user an employee number, active status, department, and position.
- [ ] Confirm the user appears in the employment directory.
- [ ] Designate the actively employed user as an organization administrator.
- [ ] Confirm a department from another organization cannot be submitted with the selected organization.
- [ ] Suspend the employment profile and confirm the linked account cannot sign in.
- [ ] Restore active employment and confirm authentication succeeds.
- [ ] Confirm a public user receives HTTP 403 for `/admin/iam`.
- [ ] Inspect IAM audit events without using real employee information.
- [ ] Check forms and tables at approximately 390px, 768px, and desktop widths.
