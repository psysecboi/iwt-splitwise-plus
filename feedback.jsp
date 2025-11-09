<%@ page import="java.io.*" %>
<html>
<head><meta charset="utf-8"/><title>Feedback</title></head>
<body>
  <h2>Send Feedback</h2>
  <form action="backend/feedback.php" method="post">
    <input type="text" name="user_id" placeholder="Your user ID (optional)" />
    <textarea name="message" placeholder="Your feedback" required></textarea>
    <button type="submit">Send</button>
  </form>
</body>
</html>
