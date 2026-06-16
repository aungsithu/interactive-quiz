<?php
require_once __DIR__ . '/../includes/db.php';

$conn->begin_transaction();
try {
  $conn->query("INSERT INTO quizzes (title) VALUES ('General Knowledge Demo')");
  $quiz_id = $conn->insert_id;

  // Q1
  $conn->query("INSERT INTO questions (quiz_id, question_text, time_limit_sec, points, question_order)
                VALUES ($quiz_id,'What is the capital of Thailand?', 15, 1000, 1)");
  $q1 = $conn->insert_id;
  $conn->query("INSERT INTO options (question_id, option_text, is_correct, option_order)
                VALUES ($q1,'Bangkok',1,1),($q1,'Chiang Mai',0,2),($q1,'Phuket',0,3),($q1,'Pattaya',0,4)");

  // Q2
  $conn->query("INSERT INTO questions (quiz_id, question_text, time_limit_sec, points, question_order)
                VALUES ($quiz_id,'2 + 2 = ?', 10, 1000, 2)");
  $q2 = $conn->insert_id;
  $conn->query("INSERT INTO options (question_id, option_text, is_correct, option_order)
                VALUES ($q2,'3',0,1),($q2,'4',1,2),($q2,'5',0,3),($q2,'22',0,4)");

  $conn->commit();
  jresp(true, ['quiz_id'=>$quiz_id, 'message'=>'Seeded! Visit index.php']);
} catch (Throwable $e) {
  $conn->rollback();
  jresp(false, ['error'=>$e->getMessage()], 500);
}
