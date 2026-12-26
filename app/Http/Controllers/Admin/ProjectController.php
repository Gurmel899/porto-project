<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CatalogFilterRequest;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Project;
use App\Models\Skill;
use App\Services\CatalogFilter;
use App\Services\SaveProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProjectController
{
    public function index(CatalogFilterRequest $request, CatalogFilter $filter): View
    {
        $stats = DB::table('analytics_events')->where('event', 'project')->whereNotNull('project_id')
            ->selectRaw('project_id, count(*) as views, count(distinct visitor) as visitors')->groupBy('project_id');
        $filters = $request->filters();
        $query = Project::leftJoinSub($stats, 'stats', 'stats.project_id', '=', 'projects.id')
            ->select(['projects.id', 'title', 'status', 'category', 'thumbnail', 'archived', 'published', 'featured', 'views', 'visitors']);
        $projects = $filter->apply($query, $filters, ['projects.title', 'projects.category', 'projects.status'])
            ->orderBy('archived')->orderByDesc('featured')->orderBy('position')->orderBy('projects.id')->simplePaginate(15)->appends($filters);

        return view('admin.projects.index', compact('projects', 'filters'));
    }

    public function create(): View
    {
        return $this->edit(new Project);
    }

    public function edit(Project $project): View
    {
        abort_if($project->archived, 404);

        return view('admin.projects.form', [
            'project' => $project->load('skills:id'),
            'categories' => Project::distinct()->pluck('category')->merge(['Web', 'Mobile', 'Desktop', 'API'])->unique(),
            'skills' => Skill::orderBy('position')->get(['id', 'name', 'visible', 'archived']),
        ]);
    }

    public function store(ProjectRequest $request, SaveProject $save): RedirectResponse
    {
        return $this->update($request, new Project, $save);
    }

    public function update(ProjectRequest $request, Project $project, SaveProject $save): RedirectResponse
    {
        $save->handle($project, $request->validated());

        return to_route('admin.projects.index')->with('success', 'Proyek disimpan.');
    }

    public function archive(Project $project): RedirectResponse
    {
        $project->archived = true;
        $project->published = false;
        $project->save();

        return to_route('admin.projects.index')->with('success', 'Proyek diarsipkan.');
    }

    public function restore(Project $project): RedirectResponse
    {
        abort_unless($project->archived, 409);
        $project->archived = false;
        $project->published = false;
        $project->save();

        return to_route('admin.projects.index')->with('success', 'Proyek dipulihkan sebagai draf.');
    }
}
