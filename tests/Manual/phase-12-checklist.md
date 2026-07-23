# Phase 12 manual browser checklist

1. Sign in as `national.registrar` and open `/corrections`.
2. Submit a correction for an approved fictional birth or death registration using an allowlisted field.
3. Confirm a duplicate pending request is rejected.
4. Open the notification inbox and follow the correction action.
5. Approve a correction without an active certificate and confirm the value and version change.
6. Reject a separate request and confirm its source record is unchanged.
7. Attempt to approve a correction whose registration has an active certificate; confirm application is blocked until revocation.
8. Confirm the requester receives a decision notification.
9. Confirm another user cannot mark the requester’s notification as read.
10. Sign in as `public.user`; confirm `/corrections` returns HTTP 403.
