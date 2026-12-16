<?php
require_once __DIR__ . '/BaseModel.php';

class Skill extends BaseModel {
    protected $table = 'tbl_skills';
    
    public function getByProficiency($proficiency) {
        return $this->findWhere('proficiency', $proficiency);
    }
    
    public function getGroupedByCategory() {
        $skills = $this->findAll('proficiency ASC, skills_name ASC');
        $grouped = [];
        foreach ($skills as $skill) {
            $grouped[$skill['proficiency']][] = $skill;
        }
        return $grouped;
    }
}
