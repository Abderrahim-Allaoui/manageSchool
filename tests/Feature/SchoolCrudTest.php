<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Book;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchoolCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_pages_render_and_home_link_points_to_the_home_route(): void
    {
        $this->get('/')->assertOk()->assertSee('href="'.url('/').'"', false);
        foreach (['students', 'teachers', 'admins', 'books'] as $resource) {
            $this->get("/$resource")->assertOk();
            $this->get("/$resource/create")->assertOk();
        }
    }

    public function test_validation_errors_are_visible_in_student_forms(): void
    {
        $this->from('/students/create')->followingRedirects()->post('/students', [])
            ->assertOk()->assertSee('The name field is required.');
    }

    public function test_teachers_can_be_viewed_edited_and_deleted(): void
    {
        $teacher = Teacher::create([
            'nom' => 'Allaoui', 'prenom' => 'Abderrahim',
            'email' => 'teacher@example.com', 'password' => Hash::make('password123'),
        ]);
        $password = $teacher->password;

        $this->get("/teachers/{$teacher->id}")->assertOk()->assertSee('Allaoui');
        $this->get("/teachers/{$teacher->id}/edit")->assertOk()
            ->assertSee('name="nom"', false)->assertSee('Allaoui');
        $this->put("/teachers/{$teacher->id}", [
            'nom' => 'Updated', 'prenom' => 'Abderrahim', 'email' => 'teacher@example.com',
        ])->assertSessionHasNoErrors()->assertRedirect('/teachers');
        $this->assertSame('Updated', $teacher->fresh()->nom);
        $this->assertSame($password, $teacher->fresh()->password);
        $this->delete("/teachers/{$teacher->id}")->assertRedirect('/teachers');
        $this->assertModelMissing($teacher);
    }

    public function test_teacher_password_can_be_changed_but_duplicate_email_is_rejected(): void
    {
        $teacher = Teacher::create([
            'nom' => 'First', 'prenom' => 'Teacher',
            'email' => 'first@example.com', 'password' => Hash::make('password123'),
        ]);
        Teacher::create([
            'nom' => 'Other', 'prenom' => 'Teacher',
            'email' => 'other@example.com', 'password' => Hash::make('password123'),
        ]);
        $this->put("/teachers/{$teacher->id}", [
            'nom' => 'First', 'prenom' => 'Teacher', 'email' => 'other@example.com',
        ])->assertSessionHasErrors('email');
        $this->put("/teachers/{$teacher->id}", [
            'nom' => 'First', 'prenom' => 'Teacher', 'email' => 'first@example.com',
            'password' => 'new-password123',
        ])->assertSessionHasNoErrors()->assertRedirect('/teachers');
        $this->assertTrue(Hash::check('new-password123', $teacher->fresh()->password));
    }

    public function test_books_persist_year_and_copies_through_the_complete_crud_flow(): void
    {
        $data = [
            'title' => 'School book', 'author' => 'An author', 'isbn' => '9781234567897',
            'publisher' => 'Publisher', 'year' => 2023, 'copies' => 5,
        ];
        $this->post('/books', $data)->assertSessionHasNoErrors()->assertRedirect('/books');
        $book = Book::firstOrFail();
        $this->assertDatabaseHas('books', $data);
        $this->get("/books/{$book->id}")->assertOk()->assertSee('School book');
        $this->get("/books/{$book->id}/edit")->assertOk();
        $data['copies'] = 0;
        $data['year'] = 2024;
        $this->put("/books/{$book->id}", $data)
            ->assertSessionHasNoErrors()->assertRedirect('/books');
        $this->assertDatabaseHas('books', $data);
        $this->delete("/books/{$book->id}")->assertRedirect('/books');
        $this->assertModelMissing($book);
    }

    public function test_books_reject_missing_fields_and_negative_or_fractional_stock(): void
    {
        $this->post('/books', [])->assertSessionHasErrors([
            'title', 'author', 'isbn', 'publisher', 'year', 'copies',
        ]);
        $book = Book::factory()->create();
        foreach ([-1, 1.5] as $copies) {
            $this->put("/books/{$book->id}", [
                'title' => 'Title', 'author' => 'Author', 'isbn' => '123',
                'publisher' => 'Publisher', 'year' => 2023, 'copies' => $copies,
            ])->assertSessionHasErrors('copies');
        }
        $this->assertDatabaseCount('books', 1);
    }

    public function test_book_forms_preserve_input_when_stock_validation_fails(): void
    {
        $data = [
            'title' => 'Keep my title', 'author' => 'Author', 'isbn' => '123',
            'publisher' => 'Publisher', 'year' => 2023, 'copies' => -1,
        ];
        $this->from('/books/create')->followingRedirects()->post('/books', $data)
            ->assertOk()->assertSee('value="Keep my title"', false);
        $book = Book::factory()->create();
        $this->from("/books/{$book->id}/edit")->followingRedirects()->put("/books/{$book->id}", $data)
            ->assertOk()->assertSee('value="Keep my title"', false);
    }

    public function test_teachers_beyond_the_first_page_are_reachable(): void
    {
        for ($i = 0; $i < 11; $i++) {
            Teacher::create([
                'nom' => "Teacher $i", 'prenom' => 'Test',
                'email' => "teacher$i@example.com", 'password' => Hash::make('password123'),
            ]);
        }
        $this->get('/teachers')->assertOk()->assertSee('page=2', false);
        $this->get('/teachers?page=2')->assertOk()->assertSee('Teacher 10');
    }

    public function test_student_can_be_updated_without_replacing_the_photo(): void
    {
        $student = Student::create([
            'name' => 'Student', 'email' => 'student@example.com', 'phone' => 612345678,
            'section' => 'Math', 'image' => 'existing.jpg',
        ]);
        $this->put("/students/{$student->id}", [
            'name' => 'Updated', 'email' => 'student@example.com',
            'phone' => '612345678', 'section' => 'Math',
        ])->assertSessionHasNoErrors()->assertRedirect('/students');
        $this->assertSame('Updated', $student->fresh()->name);
        $this->assertSame('existing.jpg', $student->fresh()->image);
        $this->put("/students/{$student->id}", [
            'name' => 'Updated', 'email' => 'student@example.com',
            'phone' => '612345678', 'section' => 'Math', 'image' => null,
        ])->assertSessionHasNoErrors()->assertRedirect('/students');
        $this->assertSame('existing.jpg', $student->fresh()->image);
        $this->put("/students/{$student->id}", [
            'name' => 'Updated', 'email' => 'invalid', 'phone' => '612345678', 'section' => 'Math',
        ])->assertSessionHasErrors('email');
    }

    public function test_uploaded_student_photos_have_distinct_public_filenames(): void
    {
        $directory = storage_path('framework/testing/student-public-'.\Illuminate\Support\Str::uuid());
        $this->app->usePublicPath($directory);
        try {
            foreach (['first', 'second'] as $name) {
                $this->post('/students', [
                    'name' => $name, 'email' => "$name@example.com", 'phone' => '612345678',
                    'section' => 'Math', 'image' => UploadedFile::fake()->image('photo.jpg'),
                ])->assertSessionHasNoErrors()->assertRedirect('/students');
            }
            $images = Student::pluck('image');
            $this->assertCount(2, $images->unique());
            foreach ($images as $image) {
                $this->assertFileExists(public_path("image/$image"));
            }
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($directory);
        }
    }

    public function test_student_uploads_reject_svg_files(): void
    {
        $this->post('/students', [
            'name' => 'Student', 'email' => 'student@example.com', 'phone' => '612345678',
            'section' => 'Math',
            'image' => UploadedFile::fake()->createWithContent(
                'photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
            ),
        ])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_admin_crud_and_password_preservation(): void
    {
        $this->post('/admins', [
            'name' => 'Admin', 'email' => 'admin@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors()->assertRedirect('/admins');
        $admin = Admin::firstOrFail();
        $password = $admin->password;
        $this->assertTrue(Hash::check('password123', $password));
        $this->get("/admins/{$admin->id}")->assertOk()->assertSee('Admin');
        $this->get("/admins/{$admin->id}/edit")->assertOk();
        $this->put("/admins/{$admin->id}", [
            'name' => 'Updated admin', 'email' => 'admin@example.com',
        ])->assertSessionHasNoErrors()->assertRedirect('/admins');
        $this->assertSame($password, $admin->fresh()->password);
        $this->delete("/admins/{$admin->id}")->assertRedirect('/admins');
        $this->assertModelMissing($admin);
    }

    public function test_missing_resources_return_404(): void
    {
        foreach (['students', 'teachers', 'admins', 'books'] as $resource) {
            $this->get("/$resource/999")->assertNotFound();
            $this->get("/$resource/999/edit")->assertNotFound();
            $this->put("/$resource/999", [])->assertNotFound();
            $this->delete("/$resource/999")->assertNotFound();
        }
    }
}
