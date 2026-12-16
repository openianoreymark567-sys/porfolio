<?php
require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/Profile.php';
require_once __DIR__ . '/Skill.php';
require_once __DIR__ . '/Experience.php';
require_once __DIR__ . '/Education.php';
require_once __DIR__ . '/Project.php';
require_once __DIR__ . '/Service.php';
require_once __DIR__ . '/Certification.php';
require_once __DIR__ . '/Testimonial.php';
require_once __DIR__ . '/Achievement.php';

class Chatbot extends BaseModel {
    protected $table = 'tbl_chatbot_knowledge';
    private $config;
    private $portfolioData = null;

    public function __construct() {
        parent::__construct();
        $this->config = require __DIR__ . '/../config/ai.php';
    }

    public function getProvider() {
        return $this->config['provider'] ?? 'smart';
    }

    public function getResponse($message) {
        $provider = $this->config['provider'] ?? 'smart';

        switch ($provider) {
            case 'gemini':
                $key = $this->config['gemini']['api_key'] ?? '';
                if (!empty($key)) return $this->callGemini($message, $key);
                break;
            case 'ollama':
                return $this->callOllama($message);
            case 'openrouter':
                $key = $this->config['openrouter']['api_key'] ?? '';
                if (!empty($key)) return $this->callOpenRouter($message, $key);
                break;
        }

        return $this->getSmartResponse($message);
    }

    private function loadPortfolioData() {
        if ($this->portfolioData !== null) return $this->portfolioData;

        $this->portfolioData = [
            'profile' => (new Profile())->getProfile(),
            'skills' => (new Skill())->findAll('proficiency ASC, skills_name ASC'),
            'experience' => (new Experience())->findAll('str_date DESC'),
            'education' => (new Education())->findAll('str_year DESC'),
            'projects' => (new Project())->getPublished(),
            'services' => (new Service())->findAll('sort_order ASC'),
            'certifications' => (new Certification())->findAll('issue_date DESC'),
            'testimonials' => (new Testimonial())->findAll('rating DESC'),
            'achievements' => (new Achievement())->findAll('achievement_date DESC'),
        ];

        return $this->portfolioData;
    }

    private function buildSystemPrompt() {
        $d = $this->loadPortfolioData();
        $ctx = "You are a helpful AI assistant for a portfolio website. Answer based ONLY on this data. Be concise, friendly, professional. Use markdown for readability. Never fabricate information.\n\n";

        if ($d['profile']) {
            $p = $d['profile'];
            $ctx .= "PROFILE:\n- Name: {$p['fullname']}\n- Title: {$p['tagline']}\n- Bio: {$p['description']}\n";
            $ctx .= "- Email: {$p['email']}\n- Phone: {$p['phone_num']}\n- Location: {$p['address']}\n";
            $ctx .= "- Years Experience: {$p['year_experience']}\n\n";
        }

        if (!empty($d['skills'])) {
            $ctx .= "SKILLS:\n";
            $grouped = [];
            foreach ($d['skills'] as $s) {
                $grouped[$s['proficiency']][] = $s['skills_name'];
            }
            foreach ($grouped as $level => $names) {
                $ctx .= "- {$level}: " . implode(', ', $names) . "\n";
            }
            $ctx .= "\n";
        }

        if (!empty($d['experience'])) {
            $ctx .= "EXPERIENCE:\n";
            foreach ($d['experience'] as $e) {
                $end = $e['is_current'] ? 'Present' : ($e['end_date'] ? date('M Y', strtotime($e['end_date'])) : 'Present');
                $ctx .= "- {$e['title']} at {$e['company']} ({$e['str_date']} - {$end})\n";
                if (!empty($e['description'])) $ctx .= "  {$e['description']}\n";
                if (!empty($e['technologies'])) {
                    $techs = json_decode($e['technologies'], true);
                    if (is_array($techs)) $ctx .= "  Tech: " . implode(', ', $techs) . "\n";
                }
            }
            $ctx .= "\n";
        }

        if (!empty($d['education'])) {
            $ctx .= "EDUCATION:\n";
            foreach ($d['education'] as $ed) {
                $ctx .= "- {$ed['degree']} in {$ed['department']} from {$ed['institution']} ({$ed['str_year']} - " . ($ed['end_year'] ?: 'Present') . ")\n";
            }
            $ctx .= "\n";
        }

        if (!empty($d['projects'])) {
            $ctx .= "PROJECTS:\n";
            foreach ($d['projects'] as $p) {
                $ctx .= "- {$p['title']}: {$p['description']}\n";
                if (!empty($p['tags'])) {
                    $tags = json_decode($p['tags'], true);
                    if (is_array($tags)) $ctx .= "  Tech: " . implode(', ', $tags) . "\n";
                }
                if (!empty($p['project_url'])) $ctx .= "  URL: {$p['project_url']}\n";
            }
            $ctx .= "\n";
        }

        if (!empty($d['services'])) {
            $ctx .= "SERVICES:\n";
            foreach ($d['services'] as $s) {
                $ctx .= "- {$s['service_name']}: {$s['description']}\n";
            }
            $ctx .= "\n";
        }

        if (!empty($d['certifications'])) {
            $ctx .= "CERTIFICATIONS:\n";
            foreach ($d['certifications'] as $c) {
                $ctx .= "- {$c['cert_name']} from {$c['issuer']}\n";
            }
            $ctx .= "\n";
        }

        if (!empty($d['testimonials'])) {
            $ctx .= "TESTIMONIALS:\n";
            foreach ($d['testimonials'] as $t) {
                $ctx .= "- {$t['client_name']} ({$t['client_title']}, {$t['client_company']}): \"{$t['testimonial_text']}\"\n";
            }
            $ctx .= "\n";
        }

        if (!empty($d['achievements'])) {
            $ctx .= "ACHIEVEMENTS:\n";
            foreach ($d['achievements'] as $a) {
                $ctx .= "- {$a['title']}: {$a['description']}\n";
            }
        }

        return $ctx;
    }

    private function callGemini($message, $apiKey) {
        $prompt = $this->buildSystemPrompt() . "\n\nUser question: " . $message;
        $cfg = $this->config['gemini'];

        $payload = json_encode([
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => $cfg['temperature'] ?? 0.7,
                'maxOutputTokens' => $cfg['max_tokens'] ?? 1024,
            ]
        ]);

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$cfg['model']}:generateContent?key={$apiKey}";
        $result = $this->httpPost($url, $payload);

        if ($result) {
            $data = json_decode($result, true);
            if (!empty($data['candidates'][0]['content']['parts'][0]['text'])) {
                return $data['candidates'][0]['content']['parts'][0]['text'];
            }
        }

        return $this->getSmartResponse($message);
    }

    private function callOllama($message) {
        $prompt = $this->buildSystemPrompt() . "\n\nUser question: " . $message;
        $cfg = $this->config['ollama'];

        $payload = json_encode([
            'model' => $cfg['model'],
            'prompt' => $prompt,
            'stream' => false,
            'options' => [
                'temperature' => $cfg['temperature'] ?? 0.7,
                'num_predict' => $cfg['max_tokens'] ?? 1024,
            ]
        ]);

        $url = rtrim($cfg['host'], '/') . '/api/generate';
        $result = $this->httpPost($url, $payload);

        if ($result) {
            $data = json_decode($result, true);
            if (!empty($data['response'])) {
                return $data['response'];
            }
        }

        return $this->getSmartResponse($message);
    }

    private function callOpenRouter($message, $apiKey) {
        $prompt = $this->buildSystemPrompt() . "\n\nUser question: " . $message;
        $cfg = $this->config['openrouter'];

        $payload = json_encode([
            'model' => $cfg['model'],
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => $cfg['max_tokens'] ?? 1024,
            'temperature' => $cfg['temperature'] ?? 0.7,
        ]);

        $url = 'https://openrouter.ai/api/v1/chat/completions';
        $result = $this->httpPost($url, $payload, [
            'Authorization: Bearer ' . $apiKey,
            'HTTP-Referer: http://localhost',
        ]);

        if ($result) {
            $data = json_decode($result, true);
            if (!empty($data['choices'][0]['message']['content'])) {
                return $data['choices'][0]['message']['content'];
            }
        }

        return $this->getSmartResponse($message);
    }

    private function httpPost($url, $payload, $extraHeaders = []) {
        $headers = ['Content-Type: application/json'];
        $headers = array_merge($headers, $extraHeaders);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }

    private function getSmartResponse($message) {
        $message = strtolower(trim($message));

        $greetings = ['hello', 'hey', 'good morning', 'good afternoon', 'good evening'];
        foreach ($greetings as $g) {
            if (strpos($message, $g) !== false) {
                return $this->greetResponse();
            }
        }

        if (preg_match('/\bhi\b/', $message)) {
            return $this->greetResponse();
        }

        $thanks = ['thank', 'thanks', 'appreciate'];
        foreach ($thanks as $t) {
            if (strpos($message, $t) !== false) {
                return "You're welcome! Feel free to ask if you have any other questions about this portfolio.";
            }
        }

        $farewells = ['bye', 'goodbye', 'see you', 'take care'];
        foreach ($farewells as $f) {
            if (strpos($message, $f) !== false) {
                return "Goodbye! Thanks for visiting. Feel free to come back anytime if you have more questions!";
            }
        }

        $d = $this->loadPortfolioData();

        if ($this->matchesAny($message, ['skill', 'technologies', 'tech stack', 'programming', 'languages', 'tools', 'frameworks', 'expertise', 'proficient'])) {
            return $this->skillsResponse($d);
        }

        if ($this->matchesAny($message, ['experience', 'work history', 'job', 'career', 'worked', 'employed', 'position', 'role'])) {
            return $this->experienceResponse($d);
        }

        if ($this->matchesAny($message, ['education', 'school', 'university', 'degree', 'study', 'academic', 'graduated'])) {
            return $this->educationResponse($d);
        }

        if ($this->matchesAny($message, ['project', 'portfolio', 'built', 'developed'])) {
            return $this->projectsResponse($d);
        }

        if ($this->matchesAny($message, ['service', 'offer', 'provide', 'can you do', 'what do you'])) {
            return $this->servicesResponse($d);
        }

        if ($this->matchesAny($message, ['certification', 'certificate', 'aws', 'google', 'meta', 'certified'])) {
            return $this->certificationsResponse($d);
        }

        if ($this->matchesAny($message, ['testimonial', 'review', 'feedback', 'client', 'what people say'])) {
            return $this->testimonialsResponse($d);
        }

        if ($this->matchesAny($message, ['achievement', 'award', 'accomplishment', 'recognition'])) {
            return $this->achievementsResponse($d);
        }

        if ($this->matchesAny($message, ['contact', 'email', 'reach', 'phone', 'address', 'location', 'get in touch', 'hire', 'available', 'freelance'])) {
            return $this->contactResponse($d);
        }

        if ($this->matchesAny($message, ['price', 'pricing', 'cost', 'charge', 'rate', 'fee', 'budget'])) {
            return $this->pricingResponse();
        }

        if ($this->matchesAny($message, ['who', 'your name', 'name', 'about yourself', 'about you', 'introduce'])) {
            return $this->aboutResponse($d);
        }

        if ($this->matchesAny($message, ['help', 'what can you', 'options', 'commands'])) {
            return $this->helpResponse();
        }

        $knowledge = $this->db->fetchAll("SELECT * FROM {$this->table} WHERE is_active = 1");
        $bestMatch = null;
        $bestScore = 0;
        foreach ($knowledge as $item) {
            $keywords = explode(',', strtolower($item['keywords']));
            $score = 0;
            foreach ($keywords as $kw) {
                $kw = trim($kw);
                if (!empty($kw) && strlen($kw) >= 3 && strpos($message, $kw) !== false) {
                    $score++;
                }
            }
            if ($score > 0 && $score >= $bestScore) {
                $bestScore = $score;
                $bestMatch = $item;
            }
        }

        if ($bestMatch && $bestScore > 0) {
            return $bestMatch['answer'];
        }

        return $this->fallbackResponse($message, $d);
    }

    private function matchesAny($message, $keywords) {
        foreach ($keywords as $kw) {
            if (strpos($message, $kw) !== false) return true;
        }
        return false;
    }

    private function greetResponse() {
        $d = $this->loadPortfolioData();
        $name = $d['profile']['fullname'] ?? 'the portfolio owner';
        $title = $d['profile']['tagline'] ?? 'a developer';
        return "Hello! Welcome to **{$name}**'s portfolio. I'm the AI assistant here to help you learn about {$name}'s work as {$title}.\n\nYou can ask me about:\n- Skills & technologies\n- Projects & portfolio\n- Work experience\n- Services offered\n- Education & certifications\n- How to get in touch\n\nWhat would you like to know?";
    }

    private function aboutResponse($d) {
        $p = $d['profile'];
        if (!$p) return "I don't have profile information available yet.";

        $text = "**{$p['fullname']}** - {$p['tagline']}\n\n";
        $text .= "{$p['description']}\n\n";
        $text .= "**Key Details:**\n";
        $text .= "- Based in: {$p['address']}\n";
        $text .= "- Email: {$p['email']}\n";
        $text .= "- Phone: {$p['phone_num']}\n";
        $text .= "- Years of Experience: {$p['year_experience']}\n";

        if (!empty($d['skills'])) {
            $top = array_slice($d['skills'], 0, 5);
            $text .= "\n**Top Skills:** " . implode(', ', array_column($top, 'skills_name'));
        }

        return $text;
    }

    private function skillsResponse($d) {
        $skills = $d['skills'];
        if (empty($skills)) return "Skills information is being updated. Please check back soon!";

        $text = "**Technical Skills & Expertise**\n\n";

        $grouped = [];
        foreach ($skills as $s) {
            $grouped[$s['proficiency']][] = $s['skills_name'];
        }

        $icons = ['Expert' => '🟢', 'Advanced' => '🔵', 'Intermediate' => '🟡', 'Beginner' => '⚪'];
        foreach ($grouped as $level => $names) {
            $icon = $icons[$level] ?? '⚪';
            $text .= "{$icon} **{$level}:** " . implode(', ', $names) . "\n\n";
        }

        $text .= "Total skills: " . count($skills);
        return $text;
    }

    private function experienceResponse($d) {
        $exp = $d['experience'];
        if (empty($exp)) return "Experience details are being updated. Please check back soon!";

        $text = "**Work Experience**\n\n";
        foreach ($exp as $e) {
            $end = $e['is_current'] ? 'Present' : ($e['end_date'] ? date('M Y', strtotime($e['end_date'])) : 'Present');
            $text .= "**{$e['title']}** at **{$e['company']}**\n";
            $text .= "📅 {$e['str_date']} - {$end}\n";
            if (!empty($e['description'])) {
                $text .= "{$e['description']}\n";
            }
            if (!empty($e['technologies'])) {
                $techs = json_decode($e['technologies'], true);
                if (is_array($techs)) {
                    $text .= "🛠️ Tech: " . implode(', ', $techs) . "\n";
                }
            }
            $text .= "\n";
        }

        $text .= "Total experience: " . count($exp) . " position(s)";
        return $text;
    }

    private function educationResponse($d) {
        $edu = $d['education'];
        if (empty($edu)) return "Education information is being updated. Please check back soon!";

        $text = "**Education**\n\n";
        foreach ($edu as $e) {
            $text .= "**{$e['degree']}** in **{$e['department']}**\n";
            $text .= "🏫 {$e['institution']}\n";
            $text .= "📅 {$e['str_year']} - " . ($e['end_year'] ?: 'Present') . "\n\n";
        }

        return $text;
    }

    private function projectsResponse($d) {
        $projects = $d['projects'];
        if (empty($projects)) return "Projects are being prepared. Please check back soon!";

        $text = "**Featured Projects**\n\n";
        foreach ($projects as $i => $p) {
            $text .= "**" . ($i + 1) . ". {$p['title']}**\n";
            $text .= "{$p['description']}\n";
            if (!empty($p['tags'])) {
                $tags = json_decode($p['tags'], true);
                if (is_array($tags)) {
                    $text .= "🛠️ " . implode(', ', $tags) . "\n";
                }
            }
            if (!empty($p['project_url'])) {
                $text .= "🔗 {$p['project_url']}\n";
            }
            $text .= "\n";
        }

        $text .= "Total projects: " . count($projects);
        return $text;
    }

    private function servicesResponse($d) {
        $services = $d['services'];
        if (empty($services)) return "Services information is being updated. Please check back soon!";

        $text = "**Services Offered**\n\n";
        $icons = ['Web Development' => '🌐', 'Mobile App' => '📱', 'UI/UX' => '🎨', 'API' => '⚡', 'Database' => '🗄️', 'DevOps' => '🔄'];

        foreach ($services as $s) {
            $icon = '💼';
            foreach ($icons as $key => $ic) {
                if (stripos($s['service_name'], $key) !== false) { $icon = $ic; break; }
            }
            $text .= "{$icon} **{$s['service_name']}**\n";
            $text .= "{$s['description']}\n\n";
        }

        return $text;
    }

    private function certificationsResponse($d) {
        $certs = $d['certifications'];
        if (empty($certs)) return "Certification information is being updated. Please check back soon!";

        $text = "**Certifications**\n\n";
        foreach ($certs as $c) {
            $text .= "🏅 **{$c['cert_name']}**\n";
            $text .= "Issuer: {$c['issuer']}\n";
            if (!empty($c['issue_date'])) {
                $text .= "Date: " . date('M Y', strtotime($c['issue_date'])) . "\n";
            }
            $text .= "\n";
        }

        $text .= "Total certifications: " . count($certs);
        return $text;
    }

    private function testimonialsResponse($d) {
        $testimonials = $d['testimonials'];
        if (empty($testimonials)) return "Testimonials are being collected. Check back soon!";

        $text = "**Client Testimonials**\n\n";
        foreach (array_slice($testimonials, 0, 3) as $t) {
            $stars = str_repeat('⭐', $t['rating'] ?? 5);
            $text .= "> \"{$t['testimonial_text']}\"\n";
            $text .= "— **{$t['client_name']}**, {$t['client_title']} at {$t['client_company']} {$stars}\n\n";
        }

        return $text;
    }

    private function achievementsResponse($d) {
        $achievements = $d['achievements'];
        if (empty($achievements)) return "Achievement information is being updated. Please check back soon!";

        $text = "**Achievements & Awards**\n\n";
        foreach ($achievements as $a) {
            $text .= "🏆 **{$a['title']}**\n";
            $text .= "{$a['description']}\n";
            if (!empty($a['achievement_date'])) {
                $text .= "📅 " . date('M Y', strtotime($a['achievement_date'])) . "\n";
            }
            $text .= "\n";
        }

        return $text;
    }

    private function contactResponse($d) {
        $p = $d['profile'];
        if (!$p) return "Contact information is being updated. Please check back soon!";

        $text = "**Get In Touch**\n\n";
        $text .= "📧 **Email:** {$p['email']}\n";
        $text .= "📞 **Phone:** {$p['phone_num']}\n";
        $text .= "📍 **Location:** {$p['address']}\n\n";
        $text .= "You can also use the **contact form** on this website to send a message directly.\n\n";
        $text .= "Feel free to reach out for:\n";
        $text .= "- Freelance projects\n";
        $text .= "- Full-time opportunities\n";
        $text .= "- Collaboration\n";
        $text .= "- General inquiries";

        return $text;
    }

    private function pricingResponse() {
        return "**Pricing Information**\n\n" .
            "Pricing depends on the project scope, complexity, and timeline. Here's a general guide:\n\n" .
            "- **Small projects** (landing pages, simple websites): Starting from $500\n" .
            "- **Medium projects** (web applications, e-commerce): Starting from $2,000\n" .
            "- **Large projects** (complex systems, enterprise): Starting from $5,000+\n\n" .
            "Please use the **contact form** to discuss your specific requirements and receive a custom quote.";
    }

    private function helpResponse() {
        return "**Here's what I can help you with:**\n\n" .
            "👤 **About** - Learn about the portfolio owner\n" .
            "🛠️ **Skills** - See technical expertise & proficiencies\n" .
            "💼 **Experience** - View work history & roles\n" .
            "🎓 **Education** - Academic background\n" .
            "📁 **Projects** - Browse the portfolio\n" .
            "🔧 **Services** - What services are offered\n" .
            "🏅 **Certifications** - Professional certificates\n" .
            "⭐ **Testimonials** - Client feedback & reviews\n" .
            "🏆 **Achievements** - Awards & accomplishments\n" .
            "📧 **Contact** - How to get in touch\n" .
            "💰 **Pricing** - General pricing info\n\n" .
            "Just type your question naturally!";
    }

    private function fallbackResponse($message, $d) {
        $name = $d['profile']['fullname'] ?? 'the portfolio owner';

        $suggestions = [];
        if (!empty($d['skills'])) $suggestions[] = 'skills';
        if (!empty($d['projects'])) $suggestions[] = 'projects';
        if (!empty($d['experience'])) $suggestions[] = 'experience';
        if (!empty($d['services'])) $suggestions[] = 'services';

        $text = "I'm not sure I understand that question. I can help you learn about **{$name}**'s portfolio.\n\n";

        if (!empty($suggestions)) {
            $text .= "Try asking about:\n";
            foreach ($suggestions as $s) {
                $text .= "- " . ucfirst($s) . "\n";
            }
        } else {
            $text .= "Try asking:\n- What are your skills?\n- Tell me about your projects\n- What services do you offer?\n- How can I contact you?";
        }

        $text .= "\nOr type **help** to see all available topics.";

        return $text;
    }

    public function getHelpMessage() {
        return $this->helpResponse();
    }
}
