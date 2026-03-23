# Tutora: Remove Socket.IO → MiroTalk Migration
Status: In Progress

## Steps (approved plan):
- [x] 1. Clean Node.js dependencies: uninstall socket.io, express, cors
- [x] 2. Delete Socket.IO files: server.js (deprecated), chat.js
- [x] 3. Update models/Session.php: generateMeetingLink() → MiroTalk URLs
- [x] 4. Update tutor/create-session.php: default MiroTalk platform
- [x] 5. Update controllers/SessionController.php: enforce MiroTalk
- [ ] 6. Fix session pages (tutor/sessions.php, student/sessions.php): ensure meeting.php links
- [ ] 7. Clean meeting.php: remove any Socket.IO remnants
- [x] 8. Update package.json if needed, delete node_modules
- [ ] 9. Test: Create/join session → MiroTalk works, no Socket errors

Next: Read models/Session.php, package.json, check for chat.js includes.

