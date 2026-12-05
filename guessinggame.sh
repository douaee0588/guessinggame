#!/usr/bin/env bash
# File: guessinggame.sh
# A game where the user guesses how many files are in the current directory.

# Function: returns the number of files in the current directory
function count_files {
  local count=$(ls -1 | wc -l)
  echo $count
}

correct=$(count_files)
guess=-1

echo "Welcome to the guessing game!"

while [[ $guess -ne $correct ]]
do
  echo "How many files are in the current directory? Enter your guess:"
  read guess

  # Check that the answer is a whole number
  if ! [[ $guess =~ ^[0-9]+$ ]]
  then
    echo "Please enter a whole number."
    guess=-1
  elif [[ $guess -lt $correct ]]
  then
    echo "Your guess is too low. Try again."
  elif [[ $guess -gt $correct ]]
  then
    echo "Your guess is too high. Try again."
  fi
done

echo "Congratulations! There are $correct files in this directory. You guessed it!"
