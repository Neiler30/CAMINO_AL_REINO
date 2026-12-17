<?php
require_once 'php/includes/db.php';

$result = $conn->query("SELECT COUNT(*) as cnt FROM questions");
$row = $result->fetch_assoc();
echo "Questions: " . $row['cnt'] . "\n";

$result2 = $conn->query("SELECT COUNT(*) as cnt FROM answers");
$row2 = $result2->fetch_assoc();
echo "Answers: " . $row2['cnt'] . "\n";

$result3 = $conn->query("SELECT q.id, q.question, COUNT(a.id) as answer_count FROM questions q LEFT JOIN answers a ON q.id = a.question_id GROUP BY q.id LIMIT 5");
echo "\nSample questions:\n";
while ($row3 = $result3->fetch_assoc()) {
    echo "- Q{$row3['id']}: {$row3['question']} ({$row3['answer_count']} answers)\n";
}

$conn->close();
?>