#!/bin/bash
#
# ralph-worktree.sh - Run Ralph in a git worktree for isolated testing
#
# This script creates a worktree, runs Ralph tests, and keeps the main branch clean.
# Usage: ./ralph-worktree.sh [worktree-name] [iterations]
#

set -e

WORKTREE_NAME="${1:-ralph-testing}"
WORKTREE_PATH="../${WORKTREE_NAME}"
BRANCH_NAME="ralph/${WORKTREE_NAME}"

# Ralph configuration
RALPH_PROMPT="prompts/wordpress-plugin-agent.txt"
RALPH_PRD="plans/prd.json"
RALPH_PROFILE="dev"
RALPH_ITERATIONS="${2:-10}"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${YELLOW}🐿️  Ralph Worktree Runner${NC}"
echo "=========================="

# Check if we're in a git repository
if ! git rev-parse --git-dir > /dev/null 2>&1; then
    echo -e "${RED}Error: Not in a git repository${NC}"
    exit 1
fi

# Stop wp-env in main project to free ports
MAIN_PROJECT_DIR="$(pwd)"
if [ -f ".wp-env.json" ]; then
    echo -e "${YELLOW}Stopping wp-env in main project...${NC}"
    npm run env:stop 2>/dev/null || true
fi

# Check if worktree already exists
if [ -d "$WORKTREE_PATH" ]; then
    echo -e "${GREEN}Using existing worktree: ${WORKTREE_PATH}${NC}"
    cd "$WORKTREE_PATH"
else
    echo -e "${YELLOW}Creating worktree: ${WORKTREE_PATH}${NC}"
    
    # Create branch if it doesn't exist
    if ! git show-ref --verify --quiet refs/heads/"$BRANCH_NAME"; then
        git branch "$BRANCH_NAME"
    fi
    
    # Create worktree
    git worktree add "$WORKTREE_PATH" "$BRANCH_NAME"
    cd "$WORKTREE_PATH"
    
    # Install dependencies in worktree
    echo -e "${YELLOW}Installing dependencies...${NC}"
    npm install
    cd sample-plugin && composer install && cd ..
fi

# Ensure wp-env is running
echo -e "${YELLOW}Starting wp-env...${NC}"
npm run env:start

# Run Ralph
echo -e "${GREEN}Starting Ralph...${NC}"
./ralph.sh --prompt "$RALPH_PROMPT" --prd "$RALPH_PRD" --allow-profile "$RALPH_PROFILE" "$RALPH_ITERATIONS"

echo ""
echo -e "${GREEN}✅ Ralph completed in worktree${NC}"
echo -e "Worktree location: ${WORKTREE_PATH}"
echo -e "Branch: ${BRANCH_NAME}"
echo ""
echo "To merge changes back to main:"
echo "  git checkout main"
echo "  git merge ${BRANCH_NAME}"
echo ""
echo "To remove the worktree when done:"
echo "  git worktree remove ${WORKTREE_PATH}"
