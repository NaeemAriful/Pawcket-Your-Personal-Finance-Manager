<?php
session_start();

if (!isset($_POST['message'])) {
    echo "I didn't catch that 🤔";
    exit;
}

$msg = strtolower(trim($_POST['message']));
$response = "Meoww. I am still a child 🐱. I don't understand that yet.";

//  Basic keyword matching for responses
if (preg_match('/hello|hi|hey/', $msg)) {
    $response = "Hello! 👋 How’s your budgeting going?";
} 
elseif (preg_match('/budget/', $msg)) {
    $response = "💰 You can set your budget from the 'Set Budget' section on the dashboard.";
} 
elseif (preg_match('/expense|spend|cost/', $msg)) {
    $response = "📊 To add an expense, click on 'Add Expense'.";
} 
elseif (preg_match('/income|salary|earning/', $msg)) {
    $response = "💵 You can manage income from 'Add Income' in Quick Actions.";
} 
elseif (preg_match('/goal|saving|target/', $msg)) {
    $response = "🎯 You can track and set financial goals in the 'Goals' section.";
} 
elseif (preg_match('/help|what can you do|options/', $msg)) {
    $response = "🤖 I can help with **budget, expenses, income, and goals**. Try asking me!";
}

echo $response;
?>
